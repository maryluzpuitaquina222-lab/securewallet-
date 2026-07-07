import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { getProfile } from '../api/profile';

export default function Profile() {
  const [profile, setProfile] = useState(null);
  const [error, setError] = useState('');

  useEffect(() => {
    getProfile()
      .then(setProfile)
      .catch(() => setError('No se pudo cargar el perfil'));
  }, []);

  return (
    <div>
      <h2>Mi perfil</h2>
      <Link to="/">← Volver al dashboard</Link>
      {error && <p style={{ color: 'red' }}>{error}</p>}
      {profile && (
        <ul>
          <li><strong>Nombre:</strong> {profile.full_name}</li>
          <li><strong>CI:</strong> {profile.ci}</li>
          <li><strong>Teléfono:</strong> {profile.phone}</li>
          <li><strong>Correo:</strong> {profile.email}</li>
          <li><strong>MFA activo:</strong> {profile.mfa_enabled ? 'Sí' : 'No'}</li>
          <li><strong>Roles:</strong> {profile.roles?.join(', ')}</li>
        </ul>
      )}
    </div>
  );
}