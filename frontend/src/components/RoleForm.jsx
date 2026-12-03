import { useEffect, useState } from "react";
import requestJson from "../api/requestJson.js";
import RoleRow from "./RoleRow.jsx";

/**
 * Formulaire d'attribution des rôles : liste des utilisateurs, avec un choix de rôle par ligne.
 * Réservé aux administrateurs (contrôlé par l'API).
 */
export default function RoleForm() {
    const [users, setUsers] = useState([]);
    const [roles, setRoles] = useState([]);

    const getUsers = async () => {
        try {
            const usersData = await requestJson("/api/admin/utilisateurs");
            setUsers(usersData);
        } catch (error) {
            console.error(error.message);
        }
    };

    const getRoles = async () => {
        try {
            const rolesData = await requestJson("/api/admin/roles");
            setRoles(rolesData);
        } catch (error) {
            console.error(error.message);
        }
    };

    useEffect(() => {
        getUsers();
        getRoles();
    }, []);

    if (users.length === 0) {
        return <p>Aucun utilisateur inscrit.</p>;
    }

    return (
        <table>
            <caption>Rôle de chaque utilisateur</caption>
            <thead>
                <tr>
                    <th>Pseudo</th>
                    <th>Email</th>
                    <th>Rôle</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                {users.map((user) => (
                    <RoleRow key={user.id} user={user} roles={roles} />
                ))}
            </tbody>
        </table>
    );
}
