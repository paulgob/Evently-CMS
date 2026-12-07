import { useEffect } from "react";
import { useNavigate } from "react-router";
import requestJson from "../api/requestJson.js";

/**
 * Déconnexion : ferme la session côté Symfony puis renvoie vers la page de connexion.
 */
export default function Logout() {
    const navigate = useNavigate();

    useEffect(() => {
        const logout = async () => {
            try {
                await requestJson("/api/logout", "POST");
            } catch (error) {
                console.error(error.message);
            }
            navigate("/login");
        };

        logout();
    }, [navigate]);

    return <p>Déconnexion…</p>;
}
