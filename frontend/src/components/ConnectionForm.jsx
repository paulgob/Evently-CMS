import { useState } from "react";
import requestJson from "../api/requestJson.js";
import { useNavigate } from "react-router";

/**
 * Formulaire de connexion (mode="login") ou de création de compte (mode="register").
 */
export default function ConnectionForm({ mode = "login" }) {
    const [email, setEmail] = useState("");
    const [pseudo, setPseudo] = useState("");
    const [password, setPassword] = useState("");
    const [agreeTerms, setAgreeTerms] = useState(false);
    const [error, setError] = useState(null);

    const isRegister = mode === "register";
    const navigate = useNavigate();

    const login = async () => {
        try {
            const result = await requestJson("/api/login", "POST", {
                email,
                password,
            });
            if (!result) {
                setError(
                    "Identifiants invalides. Vérifiez votre adresse e-mail et votre mot de passe.",
                );
                return;
            }
        } catch (error) {
            console.error(error.message);
        }
    };

    const register = async () => {
        try {
            const result = await requestJson("/api/register", "POST", {
                email,
                pseudo,
                plainPassword: password,
                agreeTerms,
            });
            if (!result) {
                setError(
                    "Impossible de créer le compte. Vérifiez les champs du formulaire.",
                );
                return;
            }
        } catch (error) {
            console.error(error.message);
        }
    };

    function handleSubmit(event) {
        event.preventDefault();
        setError(null);
        if (isRegister) {
            register();
        } else {
            login();
        }

        if (!error) {
            navigate("/");
        }
    }

    return (
        <form onSubmit={handleSubmit}>
            {error && <p role="alert">{error}</p>}

            <div>
                <label htmlFor="email">Adresse e-mail</label>
                <input
                    type="email"
                    id="email"
                    value={email}
                    onChange={(event) => setEmail(event.target.value)}
                    autoComplete="email"
                    required
                />
            </div>

            {isRegister && (
                <div>
                    <label htmlFor="pseudo">Pseudo</label>
                    <input
                        type="text"
                        id="pseudo"
                        value={pseudo}
                        onChange={(event) => setPseudo(event.target.value)}
                        autoComplete="username"
                        maxLength={50}
                        required
                    />
                </div>
            )}

            <div>
                <label htmlFor="password">Mot de passe</label>
                <input
                    type="password"
                    id="password"
                    value={password}
                    onChange={(event) => setPassword(event.target.value)}
                    autoComplete={
                        isRegister ? "new-password" : "current-password"
                    }
                    minLength={6}
                    required
                />
            </div>

            {isRegister && (
                <div>
                    <input
                        type="checkbox"
                        id="agreeTerms"
                        checked={agreeTerms}
                        onChange={(event) =>
                            setAgreeTerms(event.target.checked)
                        }
                        required
                    />
                    <label htmlFor="agreeTerms">
                        J'accepte les conditions d'utilisation
                    </label>
                </div>
            )}

            <button type="submit">
                {isRegister ? "Créer mon compte" : "Se connecter"}
            </button>
        </form>
    );
}
