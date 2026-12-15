import { useEffect, useState } from 'react';
import './App.css';

const API_BASE = (import.meta.env.VITE_API_URL || '').replace(/\/$/, '');

function lapTimeToMs(lap) {
  const match = /^(\d{2}):(\d{2})\.(\d{3})$/.exec(lap);
  if (!match) return 0;
  const [, min, sec, ms] = match.map(Number);
  return min * 60000 + sec * 1000 + ms;
}

export default function App() {
  const [setups, setSetups] = useState([]);
  const [health, setHealth] = useState('checking');
  const [form, setForm] = useState({
    track_name: '',
    car_model: '',
    lap_time: '',
    tire_compound: 'Soft',
    setup_notes: '',
  });

  async function refreshSetups() {
    try {
      const [healthRes, setupsRes] = await Promise.all([
        fetch(`${API_BASE}/api/health`),
        fetch(`${API_BASE}/api/setups`),
      ]);
      setHealth(healthRes.ok ? 'ok' : 'error');
      if (setupsRes.ok) {
        setSetups(await setupsRes.json());
      }
    } catch {
      setHealth('error');
    }
  }

  useEffect(() => {
    let ignore = false;

    async function fetchInitialData() {
      try {
        const [healthRes, setupsRes] = await Promise.all([
          fetch(`${API_BASE}/api/health`),
          fetch(`${API_BASE}/api/setups`),
        ]);
        if (!ignore) {
          setHealth(healthRes.ok ? 'ok' : 'error');
          if (setupsRes.ok) {
            setSetups(await setupsRes.json());
          }
        }
      } catch {
        if (!ignore) {
          setHealth('error');
        }
      }
    }

    fetchInitialData();
    return () => {
      ignore = true;
    };
  }, []);

  async function handleSubmit(e) {
    e.preventDefault();
    const res = await fetch(`${API_BASE}/api/setups`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        ...form,
        lap_time_ms: lapTimeToMs(form.lap_time),
      }),
    });

    if (res.ok) {
      setForm({
        track_name: '',
        car_model: '',
        lap_time: '',
        tire_compound: 'Soft',
        setup_notes: '',
      });
      refreshSetups();
    }
  }

  async function handleDelete(id) {
    const res = await fetch(`${API_BASE}/api/setups/${id}`, { method: 'DELETE' });
    if (res.ok) {
      refreshSetups();
    }
  }

  return (
    <main className="container">
      <header className="header">
        <div>
          <h1>VoltCar</h1>
          <p className="subtitle">Race Setup &amp; Lap Logbook</p>
        </div>
        <span className={`status ${health}`}>
          {health === 'ok' ? 'API & DB Online' : health === 'checking' ? 'Verificando...' : 'API Offline'}
        </span>
      </header>

      <form className="setup-form" onSubmit={handleSubmit}>
        <input
          placeholder="Circuito (ex: Interlagos)"
          value={form.track_name}
          onChange={(e) => setForm({ ...form, track_name: e.target.value })}
          required
        />
        <input
          placeholder="Carro (ex: Porsche 911 GT3 R)"
          value={form.car_model}
          onChange={(e) => setForm({ ...form, car_model: e.target.value })}
          required
        />
        <input
          placeholder="Tempo (ex: 01:31.420)"
          pattern="\d{2}:\d{2}\.\d{3}"
          title="Formato obrigatório: MM:SS.mmm (ex: 01:31.420)"
          value={form.lap_time}
          onChange={(e) => setForm({ ...form, lap_time: e.target.value })}
          required
        />
        <select
          value={form.tire_compound}
          onChange={(e) => setForm({ ...form, tire_compound: e.target.value })}
        >
          <option value="Soft">Composto: Soft</option>
          <option value="Medium">Composto: Medium</option>
          <option value="Hard">Composto: Hard</option>
          <option value="Wet">Composto: Wet</option>
        </select>
        <input
          className="full-width"
          placeholder="Notas de setup (asa traseira, pressão dos pneus, balanço de freio...)"
          value={form.setup_notes}
          onChange={(e) => setForm({ ...form, setup_notes: e.target.value })}
        />
        <button className="full-width" type="submit">
          Registrar Volta &amp; Setup
        </button>
      </form>

      <section className="list">
        {setups.length === 0 ? (
          <p className="empty">Nenhuma volta registrada ainda.</p>
        ) : (
          setups.map((item) => (
            <article key={item.id} className="card">
              <div>
                <strong>{item.track_name}</strong> — {item.car_model}{' '}
                <span className={`badge ${item.tire_compound}`}>{item.tire_compound}</span>
                <p className="notes">{item.setup_notes || 'Sem observações de acerto.'}</p>
              </div>
              <div className="actions">
                <span className="lap">{item.lap_time}</span>
                <button className="delete" onClick={() => handleDelete(item.id)}>
                  Excluir
                </button>
              </div>
            </article>
          ))
        )}
      </section>
    </main>
  );
}