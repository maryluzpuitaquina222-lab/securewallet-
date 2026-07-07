// src/pages/Login.jsx
import { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';

export default function Login() {
  const { login, verifyMfa } = useAuth();
  const navigate = useNavigate();

  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');

  // Estado para el segundo paso (MFA)
  const [mfaTicket, setMfaTicket] = useState(null);
  const [totpCode, setTotpCode] = useState('');

  const handleLogin = async (e) => {
    e.preventDefault();
    setError('');
    try {
      const result = await login(email, password);
      if (result.requiereMfa) {
        setMfaTicket(result.mfaTicket);
      } else {
        navigate('/');
      }
    } catch (err) {
      setError(err.response?.data?.message || 'Error al iniciar sesión');
    }
  };

  const handleMfaVerify = async (e) => {
    e.preventDefault();
    setError('');
    try {
      await verifyMfa(mfaTicket, totpCode);
      navigate('/');
    } catch (err) {
      setError(err.response?.data?.message || 'Código inválido');
    }
  };

  // Paso 2: pedir código TOTP
  if (mfaTicket) {
    return (
      <div>
        <h2>Verificación en dos pasos</h2>
        <form onSubmit={handleMfaVerify}>
          <input
            type="text"
            placeholder="Código de 6 dígitos"
            value={totpCode}
            onChange={(e) => setTotpCode(e.target.value)}
            maxLength={6}
            required
          />
          <button type="submit">Verificar</button>
        </form>
        {error && <p style={{ color: 'red' }}>{error}</p>}
      </div>
    );
  }

  // Paso 1: email + password
  return (
    <div>
      <h2>Iniciar sesión — SecureWallet</h2>
      <form onSubmit={handleLogin}>
        <input
          type="email"
          placeholder="Correo"
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          required
        />
        <input
          type="password"
          placeholder="Contraseña"
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          required
        />
        <button type="submit">Ingresar</button>
      </form>
      {error && <p style={{ color: 'red' }}>{error}</p>}
      <p>
        ¿No tienes cuenta? <Link to="/registro">Regístrate</Link>
      </p>
    </div>
  );
}