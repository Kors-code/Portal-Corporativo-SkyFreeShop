import { useEffect, useRef, useState } from "react";
import { createPortal } from "react-dom";
import type { ReactNode } from "react";
import { Link } from "react-router-dom";
import { AnimatePresence, motion } from "framer-motion";
import { LogOut, UserRound } from "lucide-react";
import type { PortalModule } from "./portalModules";
import { EASE, isPanelPage, routeOf } from "./portalShared";

export function ModuleLink({ module, className, children, onClick }: { module: PortalModule; className: string; children: ReactNode; onClick?: () => void }) {
  if (module.href.startsWith("/panel/") && isPanelPage()) {
    return (
      <Link to={routeOf(module)} className={className} onClick={onClick}>
        {children}
      </Link>
    );
  }

  return (
    <a href={module.href} className={className} onClick={onClick}>
      {children}
    </a>
  );
}

/** "Mi perfil" y "Salir" (con confirmación) para el encabezado. */
export function AccountActions() {
  const [confirm, setConfirm] = useState(false);
  const formRef = useRef<HTMLFormElement>(null);
  const dialogRef = useRef<HTMLDivElement>(null);
  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") ?? "";

  useEffect(() => {
    if (!confirm) return;
    const previous = document.activeElement as HTMLElement | null;
    const onKey = (event: KeyboardEvent) => {
      if (event.key === "Escape") setConfirm(false);
      if (event.key !== "Tab") return;
      const buttons = dialogRef.current?.querySelectorAll<HTMLButtonElement>("button");
      if (!buttons?.length) return;
      const first = buttons[0];
      const last = buttons[buttons.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    };
    document.addEventListener("keydown", onKey);
    return () => {
      document.removeEventListener("keydown", onKey);
      previous?.focus();
    };
  }, [confirm]);

  return (
    <nav className="flex flex-none items-center gap-1" aria-label="Cuenta">
      <a href="/panel/perfil" aria-label="Mi perfil" className="flex items-center gap-2 rounded-full px-3 py-2 text-sm font-semibold text-[#840028] transition hover:bg-[#840028]/[0.07]">
        <UserRound className="h-4 w-4" />
        <span className="hidden md:inline">Mi perfil</span>
      </a>
      <button type="button" aria-label="Cerrar sesión" onClick={() => setConfirm(true)} className="flex items-center gap-2 rounded-full px-3 py-2 text-sm font-semibold text-[#840028] transition hover:bg-[#840028]/[0.07]">
        <LogOut className="h-4 w-4" />
        <span className="hidden md:inline">Salir</span>
      </button>
      <form ref={formRef} action="/logout" method="POST" hidden>
        <input type="hidden" name="_token" value={csrf} />
      </form>

      {createPortal(<AnimatePresence>
        {confirm && (
          <motion.div
            className="fixed inset-0 z-[60] grid place-items-center bg-slate-900/40 p-4 backdrop-blur-sm"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={() => setConfirm(false)}
          >
            <motion.div
              ref={dialogRef}
              role="dialog"
              aria-modal="true"
              aria-labelledby="logout-t"
              className="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl"
              initial={{ opacity: 0, y: 16, scale: 0.96 }}
              animate={{ opacity: 1, y: 0, scale: 1 }}
              exit={{ opacity: 0, y: 8, scale: 0.98 }}
              transition={{ duration: 0.25, ease: EASE }}
              onClick={(event) => event.stopPropagation()}
            >
              <h2 id="logout-t" className="text-lg font-bold text-slate-900">¿Cerrar sesión?</h2>
              <div className="mt-5 flex gap-2">
                <button type="button" autoFocus onClick={() => setConfirm(false)} className="flex-1 rounded-xl border border-slate-200 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                  Cancelar
                </button>
                <button type="button" onClick={() => formRef.current?.submit()} className="flex-1 rounded-xl bg-[#840028] py-2.5 text-sm font-semibold text-white transition hover:brightness-110">
                  Salir
                </button>
              </div>
            </motion.div>
          </motion.div>
        )}
      </AnimatePresence>, document.body)}
    </nav>
  );
}
