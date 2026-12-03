import { useState } from "react";
import requestJson from "../api/requestJson.js";

/**
 * Ligne du tableau des rôles : un utilisateur, le choix de son rôle et le bouton d'enregistrement.
 */
export default function RoleRow({ user, roles }) {
    const [roleId, setRoleId] = useState(user.role.id);

    const isLocked = user.isCurrentUser;

    function handleChange(event) {
        setRoleId(Number(event.target.value));
    }

    async function handleSave() {
        try {
            const updatedUser = await requestJson(
                `/api/admin/utilisateurs/${user.id}/role`,
                "PATCH",
                { roleId },
            );
        } catch (error) {
            console.error(error.message);
        }
    }

    return (
        <tr>
            <td>{user.pseudo}</td>
            <td>{user.email}</td>
            <td>
                <select
                    aria-label={`Rôle de ${user.pseudo}`}
                    value={roleId}
                    onChange={handleChange}
                    disabled={isLocked}
                >
                    {roles.map((role) => (
                        <option key={role.id} value={role.id}>
                            {role.libelle}
                        </option>
                    ))}
                </select>
            </td>
            <td>
                {isLocked ? (
                    <p>Vous ne pouvez pas modifier votre propre rôle.</p>
                ) : (
                    <>
                        <button type="button" onClick={handleSave}>
                            Enregistrer
                        </button>
                    </>
                )}
            </td>
        </tr>
    );
}
