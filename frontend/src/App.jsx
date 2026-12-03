import { BrowserRouter, Routes, Route } from "react-router";
import AdminRolesPage from "./pages/AssignRoles.jsx";
import Home from "./pages/Home.jsx";

export default function App() {
    return (
        <BrowserRouter>
            <Routes>
                <Route path="/" element={<Home />} />
                <Route path="/admin/roles" element={<AdminRolesPage />} />
            </Routes>
        </BrowserRouter>
    );
}
