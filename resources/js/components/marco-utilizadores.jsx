import { useEffect, useRef, useState } from 'react';
import { Bell } from 'lucide-react';

const MARCO = 5;
const CHAVE = 'marco-utilizadores';
const CORES = [
  '#f7941d',
  '#00a6f4',
  '#00bc7d',
  '#ef4444',
  '#a855f7',
  '#facc15',
];

function formatar(ms) {
  const m = Math.floor(ms / 60000);
  const s = Math.floor((ms % 60000) / 1000);
  const d = Math.floor((ms % 1000) / 100);
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}.${d}`;
}

function tocarSom() {
  const audio = new (window.AudioContext || window.webkitAudioContext)();
  [523.25, 659.25, 783.99, 1046.5].forEach((freq, i) => {
    const t = audio.currentTime + i * 0.12;
    const osc = audio.createOscillator();
    const ganho = audio.createGain();
    osc.type = 'triangle';
    osc.frequency.value = freq;
    ganho.gain.setValueAtTime(0, t);
    ganho.gain.linearRampToValueAtTime(0.25, t + 0.02);
    ganho.gain.exponentialRampToValueAtTime(0.001, t + 0.5);
    osc.connect(ganho).connect(audio.destination);
    osc.start(t);
    osc.stop(t + 0.5);
  });
  [1318.5, 1760].forEach((freq, i) => {
    const t = audio.currentTime + 0.6 + i * 0.15;
    const osc = audio.createOscillator();
    const ganho = audio.createGain();
    osc.type = 'sine';
    osc.frequency.value = freq;
    ganho.gain.setValueAtTime(0.2, t);
    ganho.gain.exponentialRampToValueAtTime(0.001, t + 0.9);
    osc.connect(ganho).connect(audio.destination);
    osc.start(t);
    osc.stop(t + 0.9);
  });
}

export function MarcoUtilizadores({ total }) {
  const [aviso, setAviso] = useState(null);
  const [saindo, setSaindo] = useState(false);
  const [tocando, setTocando] = useState(false);
  const [novo, setNovo] = useState(false);
  const [decorrido, setDecorrido] = useState(0);
  const [nestaPagina, setNestaPagina] = useState(0);

  const canvasRef = useRef(null);
  const particulas = useRef([]);
  const animando = useRef(false);
  const inicioPagina = useRef(Date.now());
  const ultimoMarcoTs = useRef(Date.now());

  function lancarFesta() {
    const c = canvasRef.current;
    if (!c) return;
    for (let i = 0; i < 160; i++) {
      particulas.current.push({
        tipo: 'confete',
        x: Math.random() * c.width,
        y: -20,
        vx: (Math.random() - 0.5) * 3,
        vy: 2 + Math.random() * 3,
        rot: Math.random() * Math.PI,
        vrot: (Math.random() - 0.5) * 0.2,
        cor: CORES[Math.floor(Math.random() * CORES.length)],
        w: 8 + Math.random() * 6,
        h: 4 + Math.random() * 4,
      });
    }
    for (let i = 0; i < 14; i++) {
      particulas.current.push({
        tipo: 'balao',
        x: Math.random() * c.width,
        y: c.height + 40,
        vx: (Math.random() - 0.5) * 0.8,
        vy: -(1.5 + Math.random() * 1.5),
        cor: CORES[Math.floor(Math.random() * CORES.length)],
        r: 14 + Math.random() * 8,
        oscila: Math.random() * Math.PI * 2,
      });
    }
    if (!animando.current) desenhar();
  }

  function desenhar() {
    const c = canvasRef.current;
    if (!c) return;
    const ctx = c.getContext('2d');
    animando.current = true;
    ctx.clearRect(0, 0, c.width, c.height);

    particulas.current.forEach((p) => {
      if (p.tipo === 'confete') {
        p.x += p.vx;
        p.y += p.vy;
        p.rot += p.vrot;
        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.rotate(p.rot);
        ctx.fillStyle = p.cor;
        ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
        ctx.restore();
      } else {
        p.oscila += 0.05;
        p.x += p.vx + Math.sin(p.oscila) * 0.6;
        p.y += p.vy;
        ctx.fillStyle = p.cor;
        ctx.beginPath();
        ctx.ellipse(p.x, p.y, p.r * 0.85, p.r, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.beginPath();
        ctx.moveTo(p.x - 3, p.y + p.r);
        ctx.lineTo(p.x + 3, p.y + p.r);
        ctx.lineTo(p.x, p.y + p.r + 5);
        ctx.fill();
        ctx.strokeStyle = 'rgba(20,49,92,.4)';
        ctx.beginPath();
        ctx.moveTo(p.x, p.y + p.r + 5);
        ctx.lineTo(p.x + Math.sin(p.oscila) * 4, p.y + p.r + 25);
        ctx.stroke();
      }
    });

    particulas.current = particulas.current.filter(
      (p) => p.y < c.height + 60 && p.y > -60,
    );

    if (particulas.current.length > 0) {
      requestAnimationFrame(desenhar);
    } else {
      animando.current = false;
      ctx.clearRect(0, 0, c.width, c.height);
    }
  }

  function celebrar(marco, tempo) {
    setAviso({ marco, tempo });
    setSaindo(false);
    setTocando(true);
    setNovo(true);
    tocarSom();
    lancarFesta();
    setTimeout(() => setTocando(false), 2400);
    setTimeout(() => setSaindo(true), 3500);
    setTimeout(() => setAviso(null), 4000);
  }

  // Detecta marcos atingidos desde a última visita
  useEffect(() => {
    const atual = Math.floor(total / MARCO);
    let guardado = null;

    try {
      guardado = JSON.parse(localStorage.getItem(CHAVE));
    } catch {
      guardado = null;
    }

    if (!guardado) {
      localStorage.setItem(
        CHAVE,
        JSON.stringify({ marco: atual, ts: Date.now() }),
      );
      ultimoMarcoTs.current = Date.now();
      return;
    }

    ultimoMarcoTs.current = guardado.ts;

    if (atual > guardado.marco) {
      const tempo = formatar(Date.now() - guardado.ts);
      localStorage.setItem(
        CHAVE,
        JSON.stringify({ marco: atual, ts: Date.now() }),
      );
      ultimoMarcoTs.current = Date.now();
      celebrar(atual * MARCO, tempo);
    }
  }, [total]);

  // Ajusta o canvas ao ecrã
  useEffect(() => {
    const c = canvasRef.current;
    const ajustar = () => {
      c.width = window.innerWidth;
      c.height = window.innerHeight;
    };
    ajustar();
    window.addEventListener('resize', ajustar);
    return () => window.removeEventListener('resize', ajustar);
  }, []);

  // Cronómetros
  useEffect(() => {
    const id = setInterval(() => {
      const agora = Date.now();
      setDecorrido(agora - ultimoMarcoTs.current);
      setNestaPagina(agora - inicioPagina.current);
    }, 100);
    return () => clearInterval(id);
  }, []);

  return (
    <>
      <style>{`
        @keyframes marco-sino { 0%,100%{transform:rotate(0)} 15%{transform:rotate(18deg)} 30%{transform:rotate(-16deg)} 45%{transform:rotate(12deg)} 60%{transform:rotate(-8deg)} 75%{transform:rotate(4deg)} }
        @keyframes marco-entra { from{opacity:0;transform:translateY(-12px) scale(.96)} to{opacity:1;transform:none} }
        @keyframes marco-sai { to{opacity:0;transform:translateY(-12px)} }
      `}</style>

      <canvas
        ref={canvasRef}
        className="pointer-events-none fixed inset-0 z-50"
      />

      <div className="flex items-center gap-4">
        <button
          type="button"
          onClick={() => setNovo(false)}
          className="relative inline-flex size-9 items-center justify-center rounded-md bg-card text-muted-foreground ring-1 ring-foreground/10"
          aria-label="Notificações de marcos"
        >
          <span
            className="inline-block origin-top"
            style={{
              animation: tocando ? 'marco-sino 1.2s ease-in-out 2' : 'none',
            }}
          >
            <Bell className="size-5" />
          </span>
          {novo && (
            <span className="absolute top-1 right-1 size-2 rounded-full bg-red-500" />
          )}
        </button>

        <div className="text-xs text-muted-foreground tabular-nums">
          <p>
            Desde o último marco:{' '}
            <strong className="text-foreground">{formatar(decorrido)}</strong>
          </p>
          <p>
            Nesta página:{' '}
            <strong className="text-foreground">{formatar(nestaPagina)}</strong>
          </p>
        </div>
      </div>

      {aviso && (
        <div
          role="status"
          className="fixed top-6 right-6 z-[60] flex items-center gap-3 rounded-md bg-card px-4 py-3 shadow-lg ring-1 ring-foreground/10"
          style={{
            animation: saindo
              ? 'marco-sai .5s ease-in forwards'
              : 'marco-entra .4s ease-out',
          }}
        >
          <Bell className="size-5 text-primary" />
          <div>
            <p className="text-sm font-semibold">🎉 Marco atingido!</p>
            <p className="text-xs text-muted-foreground">
              {aviso.marco} utilizadores em {aviso.tempo}
            </p>
          </div>
        </div>
      )}
    </>
  );
}
