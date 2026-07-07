// src/pages/Register.jsx
import { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import apiClient from '../api/client';

export default function Register() {
  const navigate = useNavigate();
  const [form, setForm] = useState({
    full_name: '',
    ci: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
  });
  const [error, setError] = useState('');
  const [success, setSuccess] = useState(false);

  const handleChange = (e) => {
    setForm({ ...form, [e.target.name]: e.target.value });
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    try {
      await apiClient.post('/auth/register', form);
      setSuccess(true);
      setTimeout(() => navigate('/login'), 1500);
    } catch (err) {
      setError(err.response?.data?.message || 'Error al registrar');
    }
  };

  return (
    <div>
      <h2>Crear cuenta — SecureWallet</h2>
      {success && <p style={{ color: 'green' }}>¡Registrado! Redirigiendo al login...</p>}
      <form onSubmit={handleSubmit}>
        <input name="full_name" placeholder="Nombre completo" value={form.full_name} onChange={handleChange} required />
        <input name="ci" placeholder="CI" value={form.ci} onChange={handleChange} required />
        <input type="email" name="email" placeholder="Correo" value={form.email} onChange={handleChange} required />
        <input name="phone" placeholder="Teléfono" value={form.phone} onChange={handleChange} required />
        <input type="password" name="password" placeholder="Contraseña" value={form.password} onChange={handleChange} required />
        <input type="password" name="password_confirmation" placeholder="Confirmar contraseña" value={form.password_confirmation} onChange={handleChange} required />
        <button type="submit">Registrarme</button>
      </form>
      {error && <p style={{ color: 'red' }}>{error}</p>}
      <p>
        ¿Ya tienes cuenta? <Link to="/login">Inicia sesión</Link>
      </p>
    </div>
  );
}