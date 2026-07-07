// src/pages/AdminUsers.jsx
import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { getUsers, blockUser } from '../api/admin';

export default function AdminUsers() {
  const [data, setData] = useState(null);
  const [error, setError] = useState('');

  const load = async (page = 1) => {
    setError('');
    try {
      const result = await getUsers(page);
      setData(result);
    } catch (err) {
      setError(err.response?.data?.message || 'No se pudo cargar la lista');
    }
  };

  useEffect(() => {
    load(1);
  }, []);

  const handleToggleBlock = async (uuid, currentlyBlocked) => {
    try {
      await blockUser(uuid, !currentlyBlocked);
      load(data.current_page); // recarga la página actual
    } catch (err) {
      setError(err.response?.data?.message || 'Error al actualizar');
    }
  };

  return (
    <div>
      <h2>Panel de administrador — Usuarios</h2>
      <Link to="/">← Volver al dashboard</Link>
      {' | '}
      <Link to="/admin/auditoria">Ver bitácora →</Link>

      {error && <p style={{ color: 'red' }}>{error}</p>}

      {!data ? (
        <p>Cargando...</p>
      ) : (
        <>
          <table border="1" cellPadding="8" style={{ marginTop: '1rem', width: '100%' }}>
            <thead>
              <tr>
                <th>Nombre</th>
                <th>CI</th>
                <th>Correo</th>
                <th>Teléfono</th>
                <th>Estado</th>
                <th>Acción</th>
              </tr>
            </thead>
            <tbody>
              {data.data.map((u) => (
                <tr key={u.uuid}>
                  <td>{u.full_name}</td>
                  <td>{u.ci}</td>
                  <td>{u.email}</td>
                  <td>{u.phone}</td>
                  <td>{u.is_blocked ? 'Bloqueado' : 'Activo'}</td>
                  <td>
                    <button onClick={() => handleToggleBlock(u.uuid, u.is_blocked)}>
                      {u.is_blocked ? 'Desbloquear' : 'Bloquear'}
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>

          <div style={{ marginTop: '1rem' }}>
            <button disabled={!data.prev_page_url} onClick={() => load(data.current_page - 1)}>
              ← Anterior
            </button>
            <span style={{ margin: '0 1rem' }}>
              Página {data.current_page} de {data.last_page}
            </span>
            <button disabled={!data.next_page_url} onClick={() => load(data.current_page + 1)}>
              Siguiente →
            </button>
          </div>
        </>
      )}
    </div>
  );
}