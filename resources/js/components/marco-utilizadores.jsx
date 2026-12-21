import { usePage, usePoll } from '@inertiajs/react';
import { Bell, PartyPopper } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

// Número de utilizadores entre cada marco
const MARCO = 15;

// Só serve para não repetir a festa neste navegador (não guarda contadores)
const CHAVE_VISTO = 'marco-celebrado';

const CORES = ['#f1b56a', '#9ad8f4', '#9afbdb', '#f28b8b', '#c08fed', '#f5d965'];

const sortear = () => CORES[Math.floor(Math.random() * CORES.length)];

function formatar(ms) {
    const total = Math.max(0, ms);
    const d = Math.floor(total / 86400000);
    const h = Math.floor(total / 3600000) % 24;
    const m = Math.floor(total / 60000) % 60;
    const s = Math.floor(total / 1000) % 60;
    const tempo = `${h} h ${m} min ${s} s`;

    return d > 0 ? `${d} ${d === 1 ? 'dia' : 'dias'}, ${tempo}` : tempo;
}

// O marco N é atingido no instante em que o utilizador de ordem N foi criado
function calcularMarco(datas, agora) {
    const marco = Math.floor(datas.length / MARCO) * MARCO;

    if (marco === 0) {
        return { marco, inicio: datas[0] ?? agora, duracao: 0 };
    }

    const inicio = datas[marco - 1];
    const anterior = datas[Math.max(marco - MARCO - 1, 0)];

    return { marco, inicio, duracao: inicio - anterior };
}

function tocarSom() {
    try {
        const Contexto = window.AudioContext || window.webkitAudioContext;
        const audio = new Contexto();
        const base = audio.currentTime;

        [523.25, 659.25, 783.99, 1046.5, 1318.5, 1760].forEach((freq, i) => {
            const t = base + i * 0.12;
            const osc = audio.createOscillator();
            const ganho = audio.createGain();
            osc.type = 'triangle';
            osc.frequency.value = freq;
            ganho.gain.setValueAtTime(0.0001, t);
            ganho.gain.exponentialRampToValueAtTime(0.2, t + 0.02);
            ganho.gain.exponentialRampToValueAtTime(0.0001, t + 0.8);
            osc.connect(ganho).connect(audio.destination);
            osc.start(t);
            osc.stop(t + 0.8);
        });

        setTimeout(() => audio.close(), 2500);
    } catch {
        // Sem som se o navegador não permitir
    }
}

export function MarcoUtilizadores() {
    // Dados enviados pelo DashboardController
    const { datas, agora } = usePage().props.marco;

    const [aviso, setAviso] = useState(null);
    const [novo, setNovo] = useState(false);
    const [relogio, setRelogio] = useState(() => Date.now());
    const [desvio, setDesvio] = useState(() => agora - Date.now());

    const canvasRef = useRef(null);
    const particulas = useRef([]);
    const frame = useRef(null);
    const timers = useRef([]);

    const { marco, inicio, duracao } = calcularMarco(datas, agora);

    // Vai buscar os dados novos ao servidor
    usePoll(5000, { only: ['marco', 'dashboard'] });

    function desenhar() {
        const c = canvasRef.current;
        if (!c) return;
        const ctx = c.getContext('2d');
        ctx.clearRect(0, 0, c.width, c.height);

        particulas.current = particulas.current.filter((p) => {
            p.x += p.vx;
            p.y += p.vy;
            p.vy += p.gravidade;
            p.rot += p.vrot;
            p.vida -= p.gasto;

            ctx.save();
            ctx.globalAlpha = Math.max(0, Math.min(1, p.vida * 1.5));
            ctx.translate(p.x, p.y);
            ctx.rotate(p.rot);
            ctx.fillStyle = p.cor;
            ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
            ctx.restore();

            return p.vida > 0 && p.y < c.height + 40;
        });

        frame.current = particulas.current.length
            ? requestAnimationFrame(desenhar)
            : null;
    }

    function arrancar() {
        if (frame.current === null) {
            frame.current = requestAnimationFrame(desenhar);
        }
    }

    function confete() {
        const c = canvasRef.current;
        if (!c) return;

        for (let i = 0; i < 130; i++) {
            particulas.current.push({
                x: Math.random() * c.width,
                y: -20 - Math.random() * 120,
                vx: (Math.random() - 0.5) * 2.5,
                vy: 1.5 + Math.random() * 2.5,
                gravidade: 0.07,
                rot: Math.random() * Math.PI,
                vrot: (Math.random() - 0.5) * 0.2,
                w: 7 + Math.random() * 6,
                h: 4 + Math.random() * 4,
                cor: sortear(),
                vida: 1,
                gasto: 0.003,
            });
        }
        arrancar();
    }

    function explodir() {
        const c = canvasRef.current;
        if (!c) return;

        const x = c.width * (0.15 + Math.random() * 0.7);
        const y = c.height * (0.12 + Math.random() * 0.35);
        const cor = sortear();

        for (let i = 0; i < 70; i++) {
            const angulo = Math.random() * Math.PI * 2;
            const velocidade = 1.5 + Math.random() * 4;
            particulas.current.push({
                x,
                y,
                vx: Math.cos(angulo) * velocidade,
                vy: Math.sin(angulo) * velocidade,
                gravidade: 0.05,
                rot: 0,
                vrot: 0,
                w: 4,
                h: 4,
                cor,
                vida: 1,
                gasto: 0.018,
            });
        }
        arrancar();
    }

    function celebrar() {
        const depois = (ms, fn) => timers.current.push(setTimeout(fn, ms));

        timers.current.forEach(clearTimeout);
        timers.current = [];

        setAviso({ marco, tempo: formatar(duracao) });
        setNovo(true);
        tocarSom();
        depois(4000, () => setAviso(null));

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        [0, 450, 900].forEach((ms) => depois(ms, confete));
        [0, 350, 900, 1500, 2100].forEach((ms) => depois(ms, explodir));
    }

    // Ajusta o canvas ao ecrã
    useEffect(() => {
        const ajustar = () => {
            canvasRef.current.width = window.innerWidth;
            canvasRef.current.height = window.innerHeight;
        };
        ajustar();
        window.addEventListener('resize', ajustar);

        return () => window.removeEventListener('resize', ajustar);
    }, []);

    // Celebra cada marco uma vez neste navegador
    useEffect(() => {
        const id = setTimeout(() => {
            const visto = localStorage.getItem(CHAVE_VISTO);
            localStorage.setItem(CHAVE_VISTO, String(marco));

            if (visto !== null && marco > Number(visto)) {
                celebrar();
            }
        }, 0);

        return () => clearTimeout(id);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [marco]);

    // Corrige a diferença entre o relógio do servidor e o do dispositivo
    useEffect(() => {
        setDesvio(agora - Date.now());
    }, [agora]);

    useEffect(() => {
        const id = setInterval(() => setRelogio(Date.now()), 500);

        return () => clearInterval(id);
    }, []);

    // Limpeza ao sair da página
    useEffect(
        () => () => {
            timers.current.forEach(clearTimeout);
            cancelAnimationFrame(frame.current);
            frame.current = null;
            particulas.current = [];
        },
        [],
    );

    return (
        <>
            <style>{`
                @keyframes marco-sino { 0%,100%{transform:rotate(0)} 20%{transform:rotate(18deg)} 40%{transform:rotate(-16deg)} 60%{transform:rotate(10deg)} 80%{transform:rotate(-6deg)} }
                @keyframes marco-entra { from{opacity:0;transform:translateY(-16px) scale(.92)} to{opacity:1;transform:none} }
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
                            animation: aviso
                                ? 'marco-sino 1.2s ease-in-out 2'
                                : 'none',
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
                        <strong className="text-foreground">
                            {formatar(relogio + desvio - inicio)}
                        </strong>
                    </p>
                    <p>
                        Próximo marco:{' '}
                        <strong className="text-foreground">
                            {MARCO - (datas.length % MARCO) === 1
                                ? 'falta 1 utilizador'
                                : `faltam ${MARCO - (datas.length % MARCO)} utilizadores`}{' '}
                            ({datas.length % MARCO}/{MARCO})
                        </strong>
                    </p>
                </div>
            </div>

            {aviso && (
                <div
                    role="status"
                    className="fixed top-6 right-6 z-[60] flex w-72 items-center gap-3 rounded-md bg-card px-4 py-3 shadow-xl ring-1 ring-foreground/10"
                    style={{ animation: 'marco-entra .5s ease-out' }}
                >
                    <PartyPopper className="size-6 shrink-0 text-primary" />
                    <div>
                        <p className="text-sm font-semibold">Marco atingido!</p>
                        <p className="text-xs text-muted-foreground">
                            {aviso.marco} utilizadores em {aviso.tempo}
                        </p>
                    </div>
                </div>
            )}
        </>
    );
}