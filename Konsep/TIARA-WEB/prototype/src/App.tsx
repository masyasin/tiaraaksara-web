import { useEffect } from "react";
import { unitById } from "@/data/units";
import { useView } from "@/lib/routing";
import { useParallax, useReveal } from "@/lib/reveal";
import { Portal } from "@/pages/Portal";
import { UnitPage } from "@/pages/UnitPage";
import { DomainPreview, ScrollProgress } from "@/components/layout";
import { RegistrationProvider } from "@/components/Registration";

export default function App() {
  const view = useView();
  useEffect(() => {
    document.title = view === "portal" ? "Tiara Aksara" : unitById[view].name;
  }, [view]);
  useReveal(view);
  useParallax(view);
  return (
    <RegistrationProvider>
      <ScrollProgress />
      {view === "portal" ? <Portal /> : <UnitPage key={view} u={unitById[view]} />}
      <DomainPreview view={view} />
    </RegistrationProvider>
  );
}
