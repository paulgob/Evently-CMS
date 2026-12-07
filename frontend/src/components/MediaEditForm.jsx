import { useEffect, useState } from "react";
import { useNavigate } from "react-router";
import requestJson from "../api/requestJson.js";
import Button from "./Button.jsx";

/**
 * Formulaire de modification du texte alternatif et du titre d'un média.
 * Retourne à la médiathèque une fois l'enregistrement réussi.
 */
export default function MediaEditForm({ mediaId }) {
    const navigate = useNavigate();

    const [media, setMedia] = useState(null);
    const [texteAlternatif, setTexteAlternatif] = useState("");
    const [titre, setTitre] = useState("");
    const [status, setStatus] = useState("loading");
    const [errors, setErrors] = useState([]);
    const [isSaving, setIsSaving] = useState(false);

    useEffect(() => {
        async function loadMedia() {
            // requestJson renvoie undefined si l'API répond avec une erreur.
            const data = await requestJson(`/api/medias/${mediaId}`);

            if (data) {
                setMedia(data);
                setTexteAlternatif(data.texteAlternatif);
                setTitre(data.titre ?? "");
                setStatus("ready");
            } else {
                setErrors(["Impossible de charger cette image. Elle n'existe peut-être plus, ou vous n'êtes pas connecté."]);
                setStatus("error");
            }
        }

        loadMedia();
    }, [mediaId]);

    async function handleSubmit(event) {
        event.preventDefault();
        setIsSaving(true);
        setErrors([]);

        const updated = await requestJson(`/api/medias/${mediaId}`, "PATCH", { texteAlternatif, titre });

        if (updated) {
            navigate("/mediatheque");
        } else {
            setErrors(["L'enregistrement a échoué. Vérifiez que le texte alternatif est renseigné (255 caractères maximum)."]);
            setIsSaving(false);
        }
    }

    if (status === "loading") {
        return <p>Chargement…</p>;
    }

    if (status === "error") {
        return (
            <>
                {errors.map((message) => (
                    <p key={message} role="alert">{message}</p>
                ))}
                <Button
                    texte="Retour à la médiathèque"
                    className="secondary-button"
                    onClick={() => navigate("/mediatheque")}
                />
            </>
        );
    }

    return (
        <>
            {errors.map((message) => (
                <p key={message} role="alert">{message}</p>
            ))}

            <img src={media.url} alt={media.texteAlternatif} width="300" />
            <p>
                {media.nomOriginal} ({media.typeMime}, {media.largeur} × {media.hauteur} px)
            </p>

            <form onSubmit={handleSubmit}>
                <div>
                    <label htmlFor="texteAlternatif">Texte alternatif (obligatoire)</label>
                    <input
                        type="text"
                        id="texteAlternatif"
                        value={texteAlternatif}
                        onChange={(event) => setTexteAlternatif(event.target.value)}
                        maxLength={255}
                        required
                    />
                </div>

                <div>
                    <label htmlFor="titre">Titre (facultatif)</label>
                    <input
                        type="text"
                        id="titre"
                        value={titre}
                        onChange={(event) => setTitre(event.target.value)}
                        maxLength={255}
                    />
                </div>

                <Button
                    texte={isSaving ? "Enregistrement…" : "Enregistrer"}
                    type="submit"
                    disabled={isSaving}
                />
            </form>

            <Button
                texte="Retour à la médiathèque"
                className="secondary-button"
                onClick={() => navigate("/mediatheque")}
            />
        </>
    );
}
