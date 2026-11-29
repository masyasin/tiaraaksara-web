import { createContext, useContext, useEffect, useMemo, useRef, useState, type CSSProperties, type ReactNode } from "react";
import { Check, ChevronLeft, X } from "lucide-react";
import { REGISTER_ENDPOINT, contact, waLink } from "@/data/site";
import { portalTheme, units, unitById, type UnitId } from "@/data/units";
import { media } from "@/data/media";

/* ---------- state ---------- */

type Form = {
  unit: UnitId | "";
  track: string; // SMKIT competency or pesantren formal school
  name: string; nickname: string; gender: string; birthPlace: string; birthDate: string; prevSchool: string;
  parent: string; relation: string; phone: string; email: string; address: string; source: string; note: string;
  agree: boolean;
};
const EMPTY: Form = {
  unit: "", track: "", name: "", nickname: "", gender: "", birthPlace: "", birthDate: "", prevSchool: "",
  parent: "", relation: "Ibu", phone: "", email: "", address: "", source: "", note: "", agree: false,
};
const DRAFT_KEY = "tiara-aksara-spmb-draft";
const STEPS = ["Jenjang", "Calon siswa", "Orang tua", "Periksa"];
const TRACKS: Partial<Record<UnitId, { label: string; options: string[] }>> = {
  smkit: { label: "Kompetensi keahlian yang diminati", options: ["Desain Komunikasi Visual", "Manajemen Perkantoran", "Akuntansi", "Teknik Jaringan Komputer"] },
  pesantren: { label: "Sekolah formal yang akan diikuti", options: ["SMPIT Tiara Aksara", "SMKIT Tiara Aksara"] },
};

const loadDraft = (): Form => {
  try { const raw = localStorage.getItem(DRAFT_KEY); return raw ? { ...EMPTY, ...JSON.parse(raw), agree: false } : EMPTY; } catch { return EMPTY; }
};
const saveDraft = (f: Form) => { try { localStorage.setItem(DRAFT_KEY, JSON.stringify(f)); } catch { /* storage unavailable */ } };
const clearDraft = () => { try { localStorage.removeItem(DRAFT_KEY); } catch { /* storage unavailable */ } };

const phoneOk = (p: string) => /^(\+?62|0)8\d{7,12}$/.test(p.replace(/[\s-]/g, ""));
const emailOk = (e: string) => !e || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e);

const errorsFor = (step: number, f: Form): Partial<Record<keyof Form, string>> => {
  const e: Partial<Record<keyof Form, string>> = {};
  if (step === 0) {
    if (!f.unit) e.unit = "Pilih jenjang yang dituju.";
    else if (TRACKS[f.unit] && !f.track) e.track = "Pilih salah satu.";
  }
  if (step === 1) {
    if (f.name.trim().length < 3) e.name = "Tulis nama lengkap calon siswa.";
    if (!f.gender) e.gender = "Pilih jenis kelamin.";
    if (!f.birthPlace.trim()) e.birthPlace = "Tulis kota tempat lahir.";
    if (!f.birthDate) e.birthDate = "Pilih tanggal lahir.";
  }
  if (step === 2) {
    if (f.parent.trim().length < 3) e.parent = "Tulis nama orang tua atau wali.";
    if (!phoneOk(f.phone)) e.phone = "Nomor WhatsApp diawali 08 atau 62, contoh 0812 3456 7890.";
    if (!emailOk(f.email)) e.email = "Format email belum benar.";
    if (f.address.trim().length < 10) e.address = "Tulis alamat tempat tinggal saat ini.";
  }
  if (step === 3 && !f.agree) e.agree = "Centang persetujuan untuk melanjutkan.";
  return e;
};

const formatDate = (iso: string) => {
  if (!iso) return "";
  const d = new Date(iso + "T00:00:00");
  return isNaN(+d) ? iso : d.toLocaleDateString("id-ID", { day: "numeric", month: "long", year: "numeric" });
};

const summaryRows = (f: Form): [string, string][] => {
  const u = f.unit ? unitById[f.unit] : undefined;
  return [
    ["Jenjang", u ? u.name : ""],
    ...(f.unit && TRACKS[f.unit] ? [[TRACKS[f.unit]!.label, f.track] as [string, string]] : []),
    ["Nama calon siswa", f.name],
    ["Nama panggilan", f.nickname],
    ["Jenis kelamin", f.gender],
    ["Tempat, tanggal lahir", [f.birthPlace, formatDate(f.birthDate)].filter(Boolean).join(", ")],
    ["Asal sekolah", f.prevSchool],
    ["Orang tua/wali", f.parent ? `${f.parent} (${f.relation})` : ""],
    ["WhatsApp", f.phone],
    ["Email", f.email],
    ["Alamat", f.address],
    ["Tahu dari", f.source],
    ["Catatan", f.note],
  ].filter(([, v]) => v) as [string, string][];
};

const waMessage = (f: Form) =>
  ["Assalamu'alaikum, saya ingin mendaftar SPMB 2027/2028 Tiara Aksara.", "", ...summaryRows(f).map(([k, v]) => `${k}: ${v}`)].join("\n");

/* The dialog renders outside page themes, so it carries the foundation's palette itself. */
const VARS = {
  "--paper": portalTheme.paper, "--ink": portalTheme.ink, "--brand": portalTheme.brand, "--deep": portalTheme.deep,
  "--gold": portalTheme.gold, "--accent": portalTheme.accent, "--soft": portalTheme.soft,
} as CSSProperties;

/* ---------- context ---------- */

const Ctx = createContext<(unit?: UnitId) => void>(() => {});
export const useRegistration = () => useContext(Ctx);

export function RegisterButton({ unit, className = "btn btn-gold", children = "Daftar SPMB 2027" }: { unit?: UnitId; className?: string; children?: ReactNode }) {
  const open = useRegistration();
  return <button type="button" onClick={() => open(unit)} className={className}>{children}</button>;
}

export function RegistrationProvider({ children }: { children: ReactNode }) {
  const [isOpen, setOpen] = useState(false);
  const [form, setForm] = useState<Form>(loadDraft);
  const [step, setStep] = useState(0);
  const [errors, setErrors] = useState<Partial<Record<keyof Form, string>>>({});
  const [status, setStatus] = useState<"idle" | "sending" | "sent" | "wa" | "error">("idle");
  const panel = useRef<HTMLDivElement>(null);
  const opener = useRef<HTMLElement | null>(null);

  const open = (unit?: UnitId) => {
    opener.current = document.activeElement as HTMLElement;
    setForm((f) => (unit && !f.unit ? { ...f, unit, track: "" } : unit && f.unit !== unit && step === 0 ? { ...f, unit, track: "" } : f));
    if (status === "sent" || status === "wa") { setStatus("idle"); setStep(0); }
    setErrors({});
    setOpen(true);
  };
  const close = () => { setOpen(false); opener.current?.focus?.(); };

  useEffect(() => { if (status === "idle") saveDraft(form); }, [form, status]);

  useEffect(() => {
    if (window.location.hash === "#daftar") open();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  useEffect(() => {
    if (!isOpen) return;
    const onKey = (e: KeyboardEvent) => { if (e.key === "Escape") close(); };
    window.addEventListener("keydown", onKey);
    document.documentElement.style.overflow = "hidden";
    const t = setTimeout(() => panel.current?.querySelector<HTMLElement>("[data-autofocus], input, button.choice")?.focus(), 320);
    return () => { window.removeEventListener("keydown", onKey); document.documentElement.style.overflow = ""; clearTimeout(t); };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [isOpen, step]);

  const set = <K extends keyof Form>(k: K, v: Form[K]) => {
    setForm((f) => ({ ...f, [k]: v, ...(k === "unit" ? { track: "" } : {}) }));
    setErrors((e) => ({ ...e, [k]: undefined }));
  };

  const next = () => {
    const e = errorsFor(step, form);
    setErrors(e);
    if (Object.keys(e).length) {
      setTimeout(() => panel.current?.querySelector<HTMLElement>("[aria-invalid=true]")?.focus(), 0);
      return;
    }
    if (step < 3) setStep(step + 1);
    else submit();
  };

  const submit = async () => {
    if (!REGISTER_ENDPOINT) { setStatus("wa"); clearDraft(); return; }
    setStatus("sending");
    try {
      const res = await fetch(REGISTER_ENDPOINT, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ ...form, academicYear: "2027/2028" }) });
      if (!res.ok) throw new Error(String(res.status));
      setStatus("sent"); clearDraft();
    } catch { setStatus("error"); }
  };

  const startOver = () => { setForm(EMPTY); setStep(0); setStatus("idle"); setErrors({}); };

  const u = form.unit ? unitById[form.unit] : undefined;
  const side = u ? media[u.id] : media["hero-2"];
  const msg = useMemo(() => waMessage(form), [form]);
  const done = status === "sent" || status === "wa";

  return (
    <Ctx.Provider value={open}>
      {children}
      <div style={VARS} className="contents">
      <div className={`reg-overlay fixed inset-0 z-[60] bg-[#071f17]/55 backdrop-blur-sm ${isOpen ? "is-open" : ""}`} onClick={close} aria-hidden />
      <div
        ref={panel}
        role="dialog"
        aria-modal="true"
        aria-labelledby="reg-title"
        inert={!isOpen}
        className={`reg-panel fixed inset-0 z-[61] flex items-stretch justify-center sm:p-6 ${isOpen ? "is-open" : ""}`}
        onClick={(e) => { if (e.target === e.currentTarget) close(); }}
      >
        <div className="grid w-full max-w-[1040px] overflow-hidden bg-white shadow-[0_40px_100px_-30px_rgba(7,37,25,.6)] sm:rounded-[32px] md:grid-cols-[300px_minmax(0,1fr)]">
          {/* Side: progress */}
          <aside className="relative hidden flex-col justify-between overflow-hidden p-8 text-white md:flex" style={{ background: "radial-gradient(120% 90% at 0% 0%, rgb(13 58 45), rgb(7 37 25) 75%)" }}>
            <div className="relative z-10">
              <p className="font-display text-[26px] leading-tight">Pendaftaran<br />2027/2028</p>
              <ol className="mt-8 grid gap-1">
                {STEPS.map((s, i) => (
                  <li key={s} className={`flex items-center gap-3 rounded-full py-2 text-[15px] transition-colors ${i === step && !done ? "text-white" : i < step || done ? "text-white/80" : "text-white/45"}`}>
                    <span className={`grid h-8 w-8 flex-none place-items-center rounded-full text-[14px] transition-colors ${i < step || done ? "gilt text-[#2b1f08]" : i === step ? "border border-[#e3c98a] text-[#e3c98a]" : "border border-white/25"}`}>
                      {i < step || done ? <Check size={15} /> : i + 1}
                    </span>
                    {s}
                  </li>
                ))}
              </ol>
            </div>
            {side && (
              <div className="relative z-10 mx-auto mt-8 aspect-[3/4] w-full max-w-[220px] overflow-hidden rounded-t-[999px] rounded-b-[20px] bg-white/10">
                <img src={side} alt="" className={`h-full w-full ${u && u.id !== "pesantren" ? "object-contain object-bottom" : "object-cover"}`} />
              </div>
            )}
          </aside>

          {/* Main */}
          <div className="flex max-h-[100dvh] min-h-0 flex-col sm:max-h-[calc(100dvh-48px)]">
            <div className="flex items-center justify-between gap-4 border-b border-[#eee6d3] px-6 py-4 sm:px-10">
              <div>
                <p className="text-[13px] text-[#1c2621]/55">{done ? "Selesai" : `Langkah ${step + 1} dari ${STEPS.length}`}</p>
                <h2 id="reg-title" className="font-display text-[24px] text-[#0d3a2d]">{done ? "Terima kasih" : STEPS[step] === "Periksa" ? "Periksa data Anda" : `Data ${STEPS[step].toLowerCase()}`}</h2>
              </div>
              <button type="button" onClick={close} aria-label="Tutup formulir" className="grid h-11 w-11 flex-none place-items-center rounded-full bg-[#f5f6f2] text-[#0d3a2d] hover:bg-[#ece8da]"><X size={20} /></button>
            </div>
            <div className="h-1 bg-[#f1ede2]"><div className="h-full gilt transition-[width] duration-500" style={{ width: `${done ? 100 : ((step + 1) / STEPS.length) * 100}%` }} /></div>

            <div className="min-h-0 flex-1 overflow-y-auto px-6 py-8 sm:px-10">
              <div key={done ? "done" : step} className="enter">
                {done ? (
                  <Done status={status} form={form} msg={msg} onAgain={startOver} onClose={close} />
                ) : step === 0 ? (
                  <fieldset>
                    <legend className="mb-5 text-[16px] text-[#1c2621]/70">Pilih jenjang yang dituju untuk tahun ajaran 2027/2028.</legend>
                    <div className="grid gap-3 sm:grid-cols-2" role="radiogroup" aria-invalid={!!errors.unit}>
                      {units.map((x) => {
                        const on = form.unit === x.id;
                        return (
                          <button
                            key={x.id} type="button" role="radio" aria-checked={on}
                            onClick={() => set("unit", x.id)}
                            className={`choice flex items-center gap-4 rounded-2xl border p-4 text-left transition-[border-color,box-shadow,background-color] ${on ? "border-[#b48a3c] bg-[#fbf7ec] shadow-[0_0_0_3px_rgba(180,138,60,.18)]" : "border-[#e9e4d6] hover:border-[#d9c79c]"}`}
                          >
                            <span className="h-10 w-10 flex-none rounded-t-full rounded-b-md" style={{ background: `rgb(${x.theme.brand})` }} />
                            <span className="min-w-0">
                              <span className="block font-display text-[19px] text-[#0d3a2d]">{x.name}</span>
                              <span className="block text-[14px] text-[#1c2621]/60">{x.age}</span>
                            </span>
                            <span className={`ml-auto grid h-6 w-6 flex-none place-items-center rounded-full border transition-colors ${on ? "border-[#b48a3c] bg-[#b48a3c] text-white" : "border-[#d8d2c2]"}`}>{on && <Check size={14} />}</span>
                          </button>
                        );
                      })}
                    </div>
                    <Err msg={errors.unit} />
                    {form.unit && TRACKS[form.unit] && (
                      <div className="enter mt-8">
                        <Select label={TRACKS[form.unit]!.label} value={form.track} onChange={(v) => set("track", v)} options={TRACKS[form.unit]!.options} error={errors.track} required />
                      </div>
                    )}
                  </fieldset>
                ) : step === 1 ? (
                  <div className="grid gap-5 sm:grid-cols-2">
                    <Field className="sm:col-span-2" label="Nama lengkap" value={form.name} onChange={(v) => set("name", v)} error={errors.name} required autoComplete="off" hint="Sesuai akta kelahiran" />
                    <Field label="Nama panggilan" value={form.nickname} onChange={(v) => set("nickname", v)} autoComplete="off" />
                    <Radio label="Jenis kelamin" value={form.gender} onChange={(v) => set("gender", v)} options={["Laki-laki", "Perempuan"]} error={errors.gender} required />
                    <Field label="Tempat lahir" value={form.birthPlace} onChange={(v) => set("birthPlace", v)} error={errors.birthPlace} required autoComplete="off" />
                    <Field label="Tanggal lahir" type="date" value={form.birthDate} onChange={(v) => set("birthDate", v)} error={errors.birthDate} required />
                    <Field className="sm:col-span-2" label={form.unit === "tkq" || form.unit === "tkit" ? "Asal PAUD atau TK (jika ada)" : "Asal sekolah"} value={form.prevSchool} onChange={(v) => set("prevSchool", v)} autoComplete="off" />
                  </div>
                ) : step === 2 ? (
                  <div className="grid gap-5 sm:grid-cols-2">
                    <Field label="Nama orang tua atau wali" value={form.parent} onChange={(v) => set("parent", v)} error={errors.parent} required autoComplete="name" />
                    <Radio label="Hubungan" value={form.relation} onChange={(v) => set("relation", v)} options={["Ibu", "Ayah", "Wali"]} />
                    <Field label="Nomor WhatsApp" type="tel" inputMode="tel" value={form.phone} onChange={(v) => set("phone", v)} error={errors.phone} required autoComplete="tel" hint="Tim SPMB akan menghubungi nomor ini" />
                    <Field label="Email" type="email" value={form.email} onChange={(v) => set("email", v)} error={errors.email} autoComplete="email" />
                    <Field className="sm:col-span-2" label="Alamat tempat tinggal" textarea value={form.address} onChange={(v) => set("address", v)} error={errors.address} required autoComplete="street-address" />
                    <Select label="Tahu Tiara Aksara dari" value={form.source} onChange={(v) => set("source", v)} options={["Keluarga atau teman", "Instagram", "TikTok", "YouTube", "Situs web", "Spanduk atau brosur", "Alumni", "Lainnya"]} />
                    <Field label="Catatan untuk tim SPMB" value={form.note} onChange={(v) => set("note", v)} autoComplete="off" />
                  </div>
                ) : (
                  <div>
                    <dl className="grid gap-x-8 rounded-3xl bg-[#f7f6f1] p-6 sm:grid-cols-[180px_minmax(0,1fr)] sm:p-8">
                      {summaryRows(form).map(([k, v]) => (
                        <div key={k} className="contents">
                          <dt className="pt-3 text-[14px] text-[#1c2621]/55 sm:pb-3">{k}</dt>
                          <dd className="pb-3 text-[16px] text-[#0d3a2d] sm:pt-3">{v}</dd>
                        </div>
                      ))}
                    </dl>
                    <div className="mt-6 flex flex-wrap gap-2">
                      {["Jenjang", "Calon siswa", "Orang tua"].map((s, i) => (
                        <button key={s} type="button" onClick={() => setStep(i)} className="min-h-[40px] rounded-full border border-[#e2dccb] px-4 text-[14px] text-[#0d3a2d] hover:border-[#b48a3c]">Ubah {s.toLowerCase()}</button>
                      ))}
                    </div>
                    <label className={`mt-8 flex cursor-pointer items-start gap-3 rounded-2xl border p-4 ${errors.agree ? "border-[#b4432f]" : "border-[#e9e4d6]"}`}>
                      <input type="checkbox" checked={form.agree} onChange={(e) => set("agree", e.target.checked)} aria-invalid={!!errors.agree} className="mt-1 h-5 w-5 flex-none accent-[#b48a3c]" />
                      <span className="text-[15px] text-[#1c2621]/80">Data di atas benar, dan saya bersedia dihubungi tim SPMB Tiara Aksara melalui WhatsApp atau telepon.</span>
                    </label>
                    <Err msg={errors.agree} />
                    {status === "error" && (
                      <p role="alert" className="mt-5 rounded-2xl bg-[#fbeeea] p-4 text-[15px] text-[#8a2f1f]">
                        Data belum terkirim karena koneksi ke server gagal. Coba kirim lagi, atau{" "}
                        <a className="font-semibold underline" href={waLink(msg)} target="_blank" rel="noreferrer">kirim lewat WhatsApp</a>.
                      </p>
                    )}
                  </div>
                )}
              </div>
            </div>

            {!done && (
              <div className="flex items-center justify-between gap-3 border-t border-[#eee6d3] px-6 py-4 sm:px-10">
                {step > 0 ? (
                  <button type="button" onClick={() => setStep(step - 1)} className="inline-flex min-h-[48px] items-center gap-1 rounded-full px-4 text-[15px] font-medium text-[#0d3a2d] hover:bg-[#f5f6f2]"><ChevronLeft size={18} /> Kembali</button>
                ) : <span className="text-[13px] text-[#1c2621]/50">Isian tersimpan otomatis di perangkat ini.</span>}
                <button type="button" onClick={next} disabled={status === "sending"} className="btn btn-gold disabled:opacity-60">
                  {step < 3 ? "Lanjut" : status === "sending" ? "Mengirim…" : "Kirim pendaftaran"}
                </button>
              </div>
            )}
          </div>
        </div>
      </div>
      </div>
    </Ctx.Provider>
  );
}

/* ---------- pieces ---------- */

function Done({ status, form, msg, onAgain, onClose }: { status: string; form: Form; msg: string; onAgain: () => void; onClose: () => void }) {
  const [copied, setCopied] = useState(false);
  const copy = async () => {
    try { await navigator.clipboard.writeText(msg); setCopied(true); setTimeout(() => setCopied(false), 2400); } catch { setCopied(false); }
  };
  const first = form.name.split(" ")[0];
  if (status === "sent") {
    return (
      <div className="max-w-[52ch]">
        <span className="grid h-14 w-14 place-items-center rounded-full gilt text-[#2b1f08]"><Check size={26} /></span>
        <p className="mt-6 font-display text-[28px] leading-tight text-[#0d3a2d]">Pendaftaran {first} sudah kami terima.</p>
        <p className="mt-4 text-[16px] text-[#1c2621]/70">Tim SPMB akan menghubungi {form.phone} dalam jam layanan, {contact.hours}.</p>
        <div className="mt-8 flex flex-wrap gap-3">
          <button type="button" onClick={onClose} className="btn btn-gold">Kembali ke halaman</button>
          <button type="button" onClick={onAgain} className="btn btn-line">Daftarkan anak lain</button>
        </div>
      </div>
    );
  }
  return (
    <div className="max-w-[56ch]">
      <p className="font-display text-[28px] leading-tight text-[#0d3a2d]">Satu langkah lagi: kirim data {first} ke tim SPMB.</p>
      <p className="mt-4 text-[16px] text-[#1c2621]/70">Tekan tombol di bawah. WhatsApp akan terbuka dengan pesan yang sudah berisi data pendaftaran. Tekan kirim di WhatsApp untuk menyelesaikan.</p>
      <div className="mt-8 flex flex-wrap gap-3">
        <a href={waLink(msg)} target="_blank" rel="noreferrer" className="btn btn-gold">Buka WhatsApp dan kirim</a>
        <button type="button" onClick={copy} className="btn btn-line">{copied ? "Data tersalin" : "Salin data"}</button>
      </div>
      <p className="mt-6 text-[14px] text-[#1c2621]/55">WhatsApp tidak terbuka? Kirim data yang disalin ke {contact.whatsappLabel}.</p>
      <button type="button" onClick={onAgain} className="mt-8 min-h-[44px] text-[15px] font-medium text-[#0d3a2d] underline underline-offset-4">Daftarkan anak lain</button>
    </div>
  );
}

const inputCls = (err?: string) =>
  `mt-2 w-full rounded-xl border bg-white px-4 text-[16px] text-[#1c2621] outline-none transition-[border-color,box-shadow] focus:border-[#b48a3c] focus:shadow-[0_0_0_3px_rgba(180,138,60,.18)] ${err ? "border-[#b4432f]" : "border-[#e2dccb]"}`;

function Label({ text, required, hint }: { text: string; required?: boolean; hint?: string }) {
  return (
    <span className="block text-[14px] font-semibold text-[#0d3a2d]">
      {text}{required ? <span className="text-[#b4432f]">&nbsp;*</span> : <span className="font-normal text-[#1c2621]/45"> (opsional)</span>}
      {hint && <span className="block text-[13px] font-normal text-[#1c2621]/55">{hint}</span>}
    </span>
  );
}

function Err({ msg }: { msg?: string }) {
  return msg ? <p role="alert" className="mt-2 text-[14px] text-[#b4432f]">{msg}</p> : null;
}

function Field({ label, value, onChange, error, required, hint, type = "text", textarea, className = "", ...rest }: {
  label: string; value: string; onChange: (v: string) => void; error?: string; required?: boolean; hint?: string; type?: string; textarea?: boolean; className?: string;
  autoComplete?: string; inputMode?: "tel" | "text" | "email";
}) {
  return (
    <label className={`block ${className}`}>
      <Label text={label} required={required} hint={hint} />
      {textarea ? (
        <textarea value={value} onChange={(e) => onChange(e.target.value)} rows={3} aria-invalid={!!error} className={`${inputCls(error)} py-3`} {...rest} />
      ) : (
        <input type={type} value={value} onChange={(e) => onChange(e.target.value)} aria-invalid={!!error} className={`${inputCls(error)} h-12`} {...rest} />
      )}
      <Err msg={error} />
    </label>
  );
}

function Select({ label, value, onChange, options, error, required }: { label: string; value: string; onChange: (v: string) => void; options: string[]; error?: string; required?: boolean }) {
  return (
    <label className="block">
      <Label text={label} required={required} />
      <select value={value} onChange={(e) => onChange(e.target.value)} aria-invalid={!!error} className={`${inputCls(error)} h-12 cursor-pointer`}>
        <option value="">Pilih…</option>
        {options.map((o) => <option key={o}>{o}</option>)}
      </select>
      <Err msg={error} />
    </label>
  );
}

function Radio({ label, value, onChange, options, error, required }: { label: string; value: string; onChange: (v: string) => void; options: string[]; error?: string; required?: boolean }) {
  return (
    <fieldset>
      <legend><Label text={label} required={required} /></legend>
      <div className="mt-2 flex flex-wrap gap-2" role="radiogroup" aria-invalid={!!error}>
        {options.map((o) => (
          <button key={o} type="button" role="radio" aria-checked={value === o} onClick={() => onChange(o)}
            className={`min-h-[48px] rounded-xl border px-5 text-[15px] transition-colors ${value === o ? "border-[#b48a3c] bg-[#fbf7ec] text-[#0d3a2d]" : "border-[#e2dccb] text-[#1c2621]/75 hover:border-[#d9c79c]"}`}>
            {o}
          </button>
        ))}
      </div>
      <Err msg={error} />
    </fieldset>
  );
}
