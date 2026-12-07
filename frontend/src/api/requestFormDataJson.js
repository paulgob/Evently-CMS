/**
 * Envoie un FormData (formulaire avec fichier) à l'API Symfony et renvoie la réponse JSON.
 * Le FormData est envoyé tel quel : pas de JSON.stringify, et pas d'en-tête Content-Type
 * (le navigateur ajoute lui-même multipart/form-data avec sa frontière).
 */
export default async function requestFormDataJson(url, method = "POST", formData = null) {
    try {
        const response = await fetch(url, {
            method,
            body: formData,
        });
        if (!response.ok) {
            throw new Error(`Response status: ${response.status}`);
        }

        const result = await response.json();
        console.log(result);
        return result;
    } catch (error) {
        console.error(error.message);
    }
}
