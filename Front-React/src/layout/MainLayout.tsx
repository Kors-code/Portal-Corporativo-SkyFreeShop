import { Outlet } from "react-router-dom";
import PortalNavbar from "../modules/portal/components/PortalNavbar";
import Footer from "../components/Footer";

export default function MainLayout() {
  return (
    <div className="min-h-screen bg-slate-50 flex flex-col">
      <PortalNavbar />
      <main className="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 pt-6 pb-8">
        <Outlet />
      </main>
      <Footer />
    </div>
  );
}
