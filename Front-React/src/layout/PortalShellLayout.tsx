import { Outlet } from "react-router-dom";
import PortalNavbar from "../modules/portal/components/PortalNavbar";

/** Barra del portal sin márgenes extra, para módulos que manejan su propio diseño. */
export default function PortalShellLayout() {
  return (
    <>
      <PortalNavbar />
      <Outlet />
    </>
  );
}
