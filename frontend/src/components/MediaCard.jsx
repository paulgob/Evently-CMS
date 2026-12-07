import { useState } from "react";
import { useNavigate } from "react-router";
import Button from "./Button.jsx";

/**
 * Carte d'un média : image, informations, lien de modification et bouton de suppression.
 * Appelle onDeleted() quand le média a été supprimé.
 */
export default function MediaCard({ media, onDeleted }) {
    const navigate = useNavigate();
    const [errors, setErrors] = useState([]);
    const [isDeleting, setIsDeleting] = useState(false);

    async function handleDelete() {
        if (!window.confirm("Supprimer cette image ?")) {
            return;
        }

        setIsDeleting(true);
        setErrors([]);

        // fetch direct : l'API répond 204 sans corps, et requestJson
        // échouerait en essayant de lire ce corps vide comme du JSON.
        const response = await fetch(`/api/medias/${media.id}`, { method: "DELETE" });

        if (response.ok) {
            onDeleted();
        } else {
            setErrors(["La suppression a échoué. Vérifiez que vous êtes connecté."]);
            setIsDeleting(false);
        }
    }

    return (
        <li>
            <img src={media.url} alt={media.texteAlternatif} width="150" />
            <p>
                {media.titre ?? media.nomOriginal}
                <br />
                Texte alternatif : {media.texteAlternatif}
                <br />
                {media.typeMime}, {media.largeur} × {media.hauteur} px, {Math.round(media.taille / 1024)} Ko
                <br />
                Ajouté le {new Date(media.dateAjout).toLocaleDateString("fr-FR")}
            </p>

            {errors.map((message) => (
                <p key={message} role="alert">{message}</p>
            ))}

            <Button
                texte="Modifier"
                className="secondary-button"
                onClick={() => navigate(`/mediatheque/edit/${media.id}`)}
            />
            <Button
                texte={isDeleting ? "Suppression…" : "Supprimer"}
                className="danger-button"
                onClick={handleDelete}
                disabled={isDeleting}
            />
        </li>
    );
}
