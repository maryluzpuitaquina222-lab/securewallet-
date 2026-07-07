// src/pages/MfaSetup.jsx
import { useState } from 'react';
import { Link } from 'react-router-dom';
import { QRCodeSVG } from 'qrcode.react';
import { enableMfa, confirmMfa } from '../api/mfa';

export default function MfaSetup() {
  const [step, setStep] = useState('inicio'); // inicio -> qr -> confirmado
  const [secret, setSecret] = useState('');
  const [otpAuthUri, setOtpAuthUri] = useState('');
  const [totpCode, setTotpCode] = useState('');
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');

  const handleGenerate = async () => {
    setError('');
    try {
      const data = await enableMfa();
      setSecret(data.secret);
      setOtpAuthUri(data.otpauth_uri);
      setStep('qr');
    } catch (err) {
      setError(err.response?.data?.message || 'Error al generar el código MFA');
    }
  };

  const handleConfirm = async (e) => {
    e.preventDefault();
    setError('');
    try {
      const data = await confirmMfa(totpCode);
      setMessage(data.message);
      setStep('confirmado');
    } catch (err) {
      setError(err.response?.data?.message || 'Código inválido');
    }
  };

  return (
    <div>
      <h2>Activar verificación en dos pasos (MFA)</h2>
      <Link to="/">← Volver al dashboard</Link>

      {step === 'inicio' && (
        <div style={{ marginTop: '1rem' }}>
          <p>
            Protege tu cuenta con Google Authenticator (o cualquier app compatible con TOTP).
            Vas a escanear un código QR y confirmar con el primer código generado.
          </p>
          <button onClick={handleGenerate}>Generar código QR</button>
        </div>
      )}

      {step === 'qr' && (
        <div style={{ marginTop: '1rem' }}>
          <p>1. Abre Google Authenticator → "+" → "Escanear código QR"</p>
          <div style={{ background: 'white', padding: '1rem', display: 'inline-block' }}>
            <QRCodeSVG value={otpAuthUri} size={220} />
          </div>
          <p>
            ¿No puedes escanear? Ingresa esta clave manualmente:{' '}
            <code>{secret}</code>
          </p>

          <form onSubmit={handleConfirm} style={{ marginTop: '1rem' }}>
            <p>2. Escribe el código de 6 dígitos que te muestra la app:</p>
            <input
              type="text"
              placeholder="Código de 6 dígitos"
              value={totpCode}
              onChange={(e) => setTotpCode(e.target.value)}
              maxLength={6}
              required
            />
            <button type="submit">Confirmar y activar</button>
          </form>
        </div>
      )}

      {step === 'confirmado' && (
        <div style={{ marginTop: '1rem' }}>
          <p style={{ color: 'green' }}>{message}</p>
          <Link to="/">Ir al dashboard →</Link>
        </div>
      )}

      {error && <p style={{ color: 'red' }}>{error}</p>}
    </div>
  );
}