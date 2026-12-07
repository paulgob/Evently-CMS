import ConnectionForm from "../components/ConnectionForm.jsx";

export default function Login() {
    return (
        <div>
            <h1>Se connecter</h1>
            <ConnectionForm mode="login" />
        </div>
    );
}
