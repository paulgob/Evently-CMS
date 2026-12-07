import { useState } from "react";
import requestFormDataJson from "../api/requestFormDataJson.js";
import Button from "./Button.jsx";

/**
 * Formulaire d'ajout d'une image à la médiathèque.
 * Appelle onUploaded() quand l'image est enregistrée.
 */
export default function MediaUploadForm({ onUploaded }) {
    const [isSending, setIsSending] = useState(false);
    const [errors, setErrors] = useState([]);
    const [success, setSuccess] = useState(false);

    async function handleSubmit(event) {
        event.preventDefault();
        const form = event.currentTarget;

        setIsSending(true);
        setErrors([]);
        setSuccess(false);

        // requestFormDataJson renvoie undefined si l'API répond avec une erreur.
        const media = await requestFormDataJson("/api/medias", "POST", new FormData(form));

        if (media) {
            form.reset();
            setSuccess(true);
            onUploaded();
        } else {
            setErrors([
                "L'envoi a échoué. Vérifiez que vous êtes connecté, que le fichier est un JPEG, PNG ou WebP de 2 Mo maximum, et que le texte alternatif est renseigné.",
            ]);
        }

        setIsSending(false);
    }

    return (
        <section>
            <h2>Ajouter une image</h2>

            {errors.map((message) => (
                <p key={message} role="alert">{message}</p>
            ))}
            {success && <p role="status">Image enregistrée.</p>}

            <form onSubmit={handleSubmit}>
                <div>
                    <label htmlFor="fichier">Fichier (JPEG, PNG ou WebP, 2 Mo maximum)</label>
                    <input
                        type="file"
                        id="fichier"
                        name="fichier"
                        accept="image/jpeg,image/png,image/webp"
                        required
                    />
                </div>

                <div>
                    <label htmlFor="texteAlternatif">Texte alternatif (obligatoire)</label>
                    <input
                        type="text"
                        id="texteAlternatif"
                        name="texteAlternatif"
                        maxLength={255}
                        required
                    />
                </div>

                <div>
                    <label htmlFor="titre">Titre (facultatif)</label>
                    <input type="text" id="titre" name="titre" maxLength={255} />
                </div>

                <Button
                    texte={isSending ? "Envoi en cours…" : "Ajouter"}
                    type="submit"
                    disabled={isSending}
                />
            </form>
        </section>
    );
}
