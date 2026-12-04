import { useParams } from "react-router";
import MediaEditForm from "../../components/MediaEditForm.jsx";

export default function EditMediatheque() {
    const { id } = useParams();

    return (
        <main>
            <h1>Modifier le fichier</h1>
            <MediaEditForm mediaId={id} />
        </main>
    );
}
