const STYLES = {
    "default-button": "bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded",
    "secondary-button": "bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded",
    "danger-button": "bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded",
};

export default function Button({
    texte,
    onClick,
    className = "default-button",
    type = "button",
    disabled = false,
}) {
    return (
        <button
            type={type}
            className={STYLES[className] ?? className}
            onClick={onClick}
            disabled={disabled}
        >
            {texte}
        </button>
    );
}
