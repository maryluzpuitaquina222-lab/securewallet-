// src/pages/History.jsx
import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { getHistory } from '../api/history';

const TYPE_LABELS = {
  TOPUP: 'Recarga',
  TRANSFER: 'Envío',
  RECEIVE: 'Recepción',
};

export default function History() {
  const [data, setData] = useState(null);
  const [error, setError] = useState('');

  const load = async (page = 1) => {
    setError('');
    try {
      const result = await getHistory(page);
      setData(result);
    } catch (err) {
      setError('No se pudo cargar el historial');
    }
  };

  useEffect(() => {
    load(1);
  }, []);

  return (
    <div>
      <h2>Historial de movimientos</h2>
      <Link to="/">← Volver al dashboard</Link>

      {error && <p style={{ color: 'red' }}>{error}</p>}

      {!data ? (
        <p>Cargando...</p>
      ) : (
        <>
          <table border="1" cellPadding="8" style={{ marginTop: '1rem', width: '100%' }}>
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Tipo</th>
                <th>Monto</th>
                <th>Descripción</th>
                <th>Saldo resultante</th>
                <th>Estado</th>
              </tr>
            </thead>
            <tbody>
              {data.data.map((tx) => (
                <tr key={tx.uuid}>
                  <td>{new Date(tx.created_at).toLocaleString()}</td>
                  <td>{TYPE_LABELS[tx.type] || tx.type}</td>
                  <td>Bs {Number(tx.amount).toFixed(2)}</td>
                  <td>{tx.description || '-'}</td>
                  <td>{tx.result_balance != null ? `Bs ${Number(tx.result_balance).toFixed(2)}` : '-'}</td>
                  <td>{tx.status}</td>
                </tr>
              ))}
            </tbody>
          </table>

          <div style={{ marginTop: '1rem' }}>
            <button
              disabled={!data.prev_page_url}
              onClick={() => load(data.current_page - 1)}
            >
              ← Anterior
            </button>
            <span style={{ margin: '0 1rem' }}>
              Página {data.current_page} de {data.last_page}
            </span>
            <button
              disabled={!data.next_page_url}
              onClick={() => load(data.current_page + 1)}
            >
              Siguiente →
            </button>
          </div>
        </>
      )}
    </div>
  );
}