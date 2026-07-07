// src/pages/Transfer.jsx
import { useState } from 'react';
import { Link } from 'react-router-dom';
import { createTransfer, confirmTransfer } from '../api/transfers';

export default function Transfer() {
  const [destinatario, setDestinatario] = useState('');
  const [monto, setMonto] = useState('');
  const [descripcion, setDescripcion] = useState('');

  const [pending, setPending] = useState(null); // datos de la transferencia creada, pendiente de confirmar
  const [totpCode, setTotpCode] = useState('');

  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  const handleCreate = async (e) => {
    e.preventDefault();
    setError('');
    try {
      const data = await createTransfer({
        destinatario,
        monto: Number(monto),
        descripcion,
      });
      setPending(data);
    } catch (err) {
      setError(err.response?.data?.message || 'Error al crear la transferencia');
    }
  };

  const handleConfirm = async (e) => {
    e.preventDefault();
    setError('');
    try {
      const data = await confirmTransfer(pending.uuid, pending.requiere_totp ? totpCode : null);
      setSuccess(`${data.message} — Nuevo saldo: Bs ${Number(data.balance).toFixed(2)}`);
      setPending(null);
      setDestinatario('');
      setMonto('');
      setDescripcion('');
      setTotpCode('');
    } catch (err) {
      setError(err.response?.data?.message || 'Error al confirmar');
    }
  };

  // Paso 2: pantalla de confirmación (RF-07)
  if (pending) {
    return (
      <div>
        <h2>Confirmar transferencia</h2>
        <p><strong>Destinatario:</strong> {pending.destinatario}</p>
        <p><strong>Monto:</strong> Bs {Number(pending.monto).toFixed(2)}</p>

        <form onSubmit={handleConfirm}>
          {pending.requiere_totp && (
            <div>
              <p>Este monto supera 500 Bs, se requiere tu código TOTP:</p>
              <input
                type="text"
                placeholder="Código de 6 dígitos"
                value={totpCode}
                onChange={(e) => setTotpCode(e.target.value)}
                maxLength={6}
                required
              />
            </div>
          )}
          <button type="submit">Confirmar envío</button>
          <button type="button" onClick={() => setPending(null)}>Cancelar</button>
        </form>
        {error && <p style={{ color: 'red' }}>{error}</p>}
      </div>
    );
  }

  // Paso 1: formulario inicial
  return (
    <div>
      <h2>Enviar dinero</h2>
      <Link to="/">← Volver al dashboard</Link>
      <form onSubmit={handleCreate}>
        <input
          type="text"
          placeholder="Correo o teléfono del destinatario"
          value={destinatario}
          onChange={(e) => setDestinatario(e.target.value)}
          required
        />
        <input
          type="number"
          step="0.01"
          min="1"
          max="5000"
          placeholder="Monto (Bs)"
          value={monto}
          onChange={(e) => setMonto(e.target.value)}
          required
        />
        <input
          type="text"
          placeholder="Descripción (opcional)"
          value={descripcion}
          onChange={(e) => setDescripcion(e.target.value)}
        />
        <button type="submit">Continuar</button>
      </form>
      {error && <p style={{ color: 'red' }}>{error}</p>}
      {success && <p style={{ color: 'green' }}>{success}</p>}
    </div>
  );
}