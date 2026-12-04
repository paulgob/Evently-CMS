import { BrowserRouter, Routes, Route, Link } from "react-router";
import AdminRolesPage from "./pages/AssignRoles.jsx";
import Home from "./pages/Home.jsx";
import Mediatheque from "./pages/mediatheque/Mediatheque.jsx";
import EditMediatheque from "./pages/mediatheque/EditMediatheque.jsx";

export default function App() {
    return (
        <BrowserRouter>
            <Routes>
                <Route path="/" element={<Home />} />
                <Route path="/admin/roles" element={<AdminRolesPage />} />
                <Route path="/mediatheque" element={<Mediatheque />} />
                <Route path="/mediatheque/edit/:id" element={<EditMediatheque />} />
            </Routes>
        </BrowserRouter>
    );
}
