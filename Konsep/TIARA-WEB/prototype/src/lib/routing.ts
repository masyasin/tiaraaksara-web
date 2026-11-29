import { useEffect, useState } from "react";
import { ROOT_DOMAIN } from "@/data/site";
import { isUnitId, type UnitId } from "@/data/units";

export type View = UnitId | "portal";

/** True when served from the real domain (tiaraaksara.sch.id or one of its subdomains). */
export const onProductionDomain = () => {
  const h = window.location.hostname;
  return h === ROOT_DOMAIN || h.endsWith("." + ROOT_DOMAIN);
};

/**
 * Production: the subdomain decides the page (sdit.tiaraaksara.sch.id → SDIT).
 * Preview/other hosts: a plain hash decides it (#sdit), otherwise the portal.
 */
export const resolveView = (): View => {
  const host = window.location.hostname;
  if (onProductionDomain()) {
    const sub = host.slice(0, Math.max(0, host.length - ROOT_DOMAIN.length - 1)).replace(/^www$/, "");
    if (isUnitId(sub)) return sub;
    if (sub === "" ) return "portal";
  }
  const hash = window.location.hash.slice(1);
  return isUnitId(hash) ? hash : "portal";
};

export const domainFor = (v: View) => (v === "portal" ? ROOT_DOMAIN : `${v}.${ROOT_DOMAIN}`);

export const hrefFor = (v: View) =>
  onProductionDomain() ? `https://${domainFor(v)}/` : v === "portal" ? "#utama" : `#${v}`;

export const useView = () => {
  const [view, setView] = useState<View>(resolveView);
  useEffect(() => {
    const on = () => {
      setView(resolveView());
      window.scrollTo({ top: 0 });
    };
    window.addEventListener("hashchange", on);
    return () => window.removeEventListener("hashchange", on);
  }, []);
  return view;
};

export const scrollToId = (id: string) => {
  document.getElementById(id)?.scrollIntoView({ behavior: "smooth", block: "start" });
};
