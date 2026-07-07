// src/pages/AdminAuditLogs.jsx
import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { getAuditLogs } from '../api/admin';

export default function AdminAuditLogs() {
  const [data, setData] = useState(null);
  const [error, setError] = useState('');

  const load = async (page = 1) => {
    setError('');
    try {
      const result = await getAuditLogs(page);
      setData(result);
    } catch (err) {
      setError(err.response?.data?.message || 'No se pudo cargar la bitácora');
    }
  };

  useEffect(() => {
    load(1);
  }, []);

  return (
    <div>
      <h2>Bitácora de auditoría</h2>
      <Link to="/admin/usuarios">← Volver a usuarios</Link>

      {error && <p style={{ color: 'red' }}>{error}</p>}

      {!data ? (
        <p>Cargando...</p>
      ) : (
        <>
          <table border="1" cellPadding="8" style={{ marginTop: '1rem', width: '100%' }}>
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Usuario</th>
                <th>Acción</th>
                <th>IP</th>
                <th>User-Agent</th>
              </tr>
            </thead>
            <tbody>
              {data.data.map((log) => (
                <tr key={log.uuid}>
                  <td>{new Date(log.created_at).toLocaleString()}</td>
                  <td>{log.user ? `${log.user.full_name} (${log.user.email})` : '—'}</td>
                  <td>{log.action}</td>
                  <td>{log.ip_address}</td>
                  <td style={{ fontSize: '0.8rem', maxWidth: '250px', wordBreak: 'break-all' }}>
                    {log.user_agent}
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