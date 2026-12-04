import { useEffect, useState } from "react";
import requestJson from "../api/requestJson.js";
import Button from "./Button.jsx";
import MediaCard from "./MediaCard.jsx";
import MediaUploadForm from "./MediaUploadForm.jsx";

// Doit correspondre au nombre d'éléments par page renvoyé par l'API (24).
const PER_PAGE = 24;

/**
 * Médiathèque : formulaire d'ajout, liste paginée des images, avec les états
 * chargement / erreur / succès.
 */
export default function MediaList() {
    const [medias, setMedias] = useState([]);
    const [total, setTotal] = useState(0);
    const [page, setPage] = useState(1);
    const [status, setStatus] = useState("loading");
    const [errors, setErrors] = useState([]);

    const pages = Math.max(1, Math.ceil(total / PER_PAGE));

    async function loadMedias(pageToLoad) {
        setStatus("loading");

        // requestJson renvoie undefined si l'API répond avec une erreur.
        const data = await requestJson(`/api/medias?page=${pageToLoad}`);

        if (data) {
            setMedias(data.items);
            setTotal(data.total);
            setPage(data.page);
            setStatus("success");
        } else {
            setErrors(["Impossible de charger les images. Vérifiez que vous êtes connecté."]);
            setStatus("error");
        }
    }

    useEffect(() => {
        loadMedias(1);
    }, []);

    function handleDeleted() {
        // Si c'était la dernière image de la page, on recule d'une page.
        loadMedias(medias.length === 1 && page > 1 ? page - 1 : page);
    }

    return (
        <>
            <MediaUploadForm onUploaded={() => loadMedias(1)} />

            <section>
                <h2>Images ({total})</h2>

                {status === "loading" && <p>Chargement…</p>}

                {status === "error" && (
                    <>
                        {errors.map((message) => (
                            <p key={message} role="alert">{message}</p>
                        ))}
                        <Button texte="Réessayer" onClick={() => loadMedias(page)} />
                    </>
                )}

                {status === "success" && medias.length === 0 && (
                    <p>Aucune image pour le moment.</p>
                )}

                {status === "success" && medias.length > 0 && (
                    <>
                        <ul>
                            {medias.map((media) => (
                                <MediaCard key={media.id} media={media} onDeleted={handleDeleted} />
                            ))}
                        </ul>

                        {pages > 1 && (
                            <nav aria-label="Pagination">
                                <Button
                                    texte="Page précédente"
                                    className="secondary-button"
                                    onClick={() => loadMedias(page - 1)}
                                    disabled={page <= 1}
                                />
                                <span> Page {page} sur {pages} </span>
                                <Button
                                    texte="Page suivante"
                                    className="secondary-button"
                                    onClick={() => loadMedias(page + 1)}
                                    disabled={page >= pages}
                                />
                            </nav>
                        )}
                    </>
                )}
            </section>
        </>
    );
}
