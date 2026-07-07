// src/pages/Dashboard.jsx
import { useState, useEffect } from 'react';
import { useAuth } from '../context/AuthContext';
import { getWallet, topup } from '../api/wallet';
import { Link } from 'react-router-dom';

export default function Dashboard() {
  const { user, logout } = useAuth();
  const [wallet, setWallet] = useState(null);
  const [amount, setAmount] = useState('');
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  const loadWallet = async () => {
    try {
      const data = await getWallet();
      setWallet(data);
    } catch (err) {
      setError('No se pudo cargar el saldo');
    }
  };

  useEffect(() => {
    loadWallet();
  }, []);

  const handleTopup = async (e) => {
    e.preventDefault();
    setError('');
    setMessage('');

    try {
      const data = await topup(Number(amount));
      setMessage(data.message);
      setWallet((prev) => ({
        ...prev,
        balance: data.balance,
      }));
      setAmount('');
    } catch (err) {
      setError(err.response?.data?.message || 'Error al recargar');
    }
  };

  const isAdmin = user?.roles?.includes('ADMIN');

  return (
    <div>
      <h1>Hola, {user?.full_name}</h1>

      <button onClick={logout}>Cerrar sesión</button>

      <h2>Saldo actual</h2>

      {wallet ? (
        <p style={{ fontSize: '2rem' }}>
          Bs {Number(wallet.balance).toFixed(2)}
        </p>
      ) : (
        <p>Cargando...</p>
      )}

      <div
        style={{
          display: 'flex',
          gap: '1rem',
          margin: '1rem 0',
          flexWrap: 'wrap',
        }}
      >
        <Link to="/perfil">Mi perfil →</Link>

        <Link to="/transferir">
          Enviar dinero →
        </Link>

        <Link to="/historial">
          Ver historial →
        </Link>

        <Link to="/mfa/activar">
          Activar MFA →
        </Link>

        {isAdmin && (
          <>
            <Link to="/admin/usuarios">
              Panel de administrador →
            </Link>

            <Link to="/admin/auditoria">
              Auditoría →
            </Link>
          </>
        )}
      </div>

      <h3>Recargar saldo</h3>

      <form onSubmit={handleTopup}>
        <input
          type="number"
          step="0.01"
          min="1"
          max="5000"
          placeholder="Monto a recargar"
          value={amount}
          onChange={(e) => setAmount(e.target.value)}
          required
        />

        <button type="submit">
          Recargar
        </button>
      </form>

      {message && (
        <p style={{ color: 'green' }}>
          {message}
        </p>
      )}

      {error && (
        <p style={{ color: 'red' }}>
          {error}
        </p>
      )}
    </div>
  );
}