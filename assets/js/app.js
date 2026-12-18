/**
 * MEDHA — Core Frontend JS (Premium UI Click Sound, Sparkle Effects, Theme, AI Helper)
 */

const MedhaSound = {
  ctx: null,
  enabled: localStorage.getItem('medha_sound') !== '0',
  volume: parseInt(localStorage.getItem('medha_volume') || '50', 10) / 100,

  init() {
    if (!this.ctx && (window.AudioContext || window.webkitAudioContext)) {
      this.ctx = new (window.AudioContext || window.webkitAudioContext)();
    }
    if (this.ctx && this.ctx.state === 'suspended') {
      this.ctx.resume();
    }
  },

  // Short, crisp, elegant UI micro-click
  play(type = 'click') {
    if (!this.enabled || this.volume <= 0) return;
    try {
      this.init();
      if (!this.ctx) return;
      const now = this.ctx.currentTime;
      const osc = this.ctx.createOscillator();
      const gain = this.ctx.createGain();

      if (type === 'success') {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(660, now);
        osc.frequency.exponentialRampToValueAtTime(990, now + 0.09);
        gain.gain.setValueAtTime(Math.max(0.001, this.volume * 0.08), now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.14);
        osc.connect(gain);
        gain.connect(this.ctx.destination);
        osc.start(now);
        osc.stop(now + 0.15);
      } else {
        // Crisp 35ms professional UI click (clearly audible)
        osc.type = 'sine';
        osc.frequency.setValueAtTime(type === 'menu' ? 880 : 1040, now);
        osc.frequency.exponentialRampToValueAtTime(520, now + 0.03);
        gain.gain.setValueAtTime(Math.max(0.01, this.volume * 0.25), now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.035);
        osc.connect(gain);
        gain.connect(this.ctx.destination);
        osc.start(now);
        osc.stop(now + 0.04);
      }
    } catch (e) {}
  }
};

// Lightweight Background Sparkle & Burst Engine
const MedhaSparkles = {
  canvas: null,
  ctx: null,
  ambient: [],
  bursts: [],
  running: false,

  init() {
    if (this.canvas) return;
    const c = document.createElement('canvas');
    c.id = 'medha-sparkle-canvas';
    document.body.prepend(c);
    this.canvas = c;
    this.ctx = c.getContext('2d');
    this.resize();
    window.addEventListener('resize', () => this.resize());

    // 3D Live Wallpaper Particles (flying toward viewer with 3D depth)
    const colors = ['#f43f5e', '#38bdf8', '#f59e0b', '#a855f7'];
    for (let i = 0; i < 85; i++) {
      this.ambient.push({
        x: (Math.random() - 0.5) * c.width * 1.5,
        y: (Math.random() - 0.5) * c.height * 1.5,
        z: Math.random() * c.width,
        color: colors[i % colors.length],
        speed: Math.random() * 2.5 + 1.2
      });
    }
    this.running = true;
    this.loop();
  },

  resize() {
    if (!this.canvas) return;
    this.canvas.width = window.innerWidth;
    this.canvas.height = window.innerHeight;
  },

  // Graceful golden & white sparkle burst (runs once per call)
  burst(cx, cy, count = 42) {
    this.init();
    const colors = ['rgba(253,230,138,', 'rgba(255,255,255,', 'rgba(252,211,77,'];
    for (let i = 0; i < count; i++) {
      const angle = (Math.PI * 2 * i) / count + (Math.random() - 0.5) * 0.3;
      const speed = Math.random() * 3.2 + 1.2;
      this.bursts.push({
        x: cx,
        y: cy,
        vx: Math.cos(angle) * speed,
        vy: Math.sin(angle) * speed,
        r: Math.random() * 2.4 + 1.0,
        alpha: 1,
        decay: Math.random() * 0.014 + 0.012,
        color: colors[i % colors.length]
      });
    }
  },

  loop() {
    if (!this.running || !this.ctx) return;
    const ctx = this.ctx;
    ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

    // Draw 3D Live Wallpaper particles
    const cx = this.canvas.width / 2;
    const cy = this.canvas.height / 2;
    for (const p of this.ambient) {
      p.z -= p.speed;
      if (p.z <= 1) {
        p.z = this.canvas.width;
        p.x = (Math.random() - 0.5) * this.canvas.width * 1.5;
        p.y = (Math.random() - 0.5) * this.canvas.height * 1.5;
      }
      const k = 320 / p.z;
      const px = cx + p.x * k;
      const py = cy + p.y * k;
      if (px >= 0 && px <= this.canvas.width && py >= 0 && py <= this.canvas.height) {
        const size = Math.max(0.8, (1 - p.z / this.canvas.width) * 4.2);
        ctx.beginPath();
        ctx.arc(px, py, size, 0, Math.PI * 2);
        ctx.fillStyle = p.color;
        ctx.globalAlpha = Math.min(0.85, (1 - p.z / this.canvas.width) + 0.2);
        ctx.fill();
        ctx.globalAlpha = 1;
      }
    }

    // Draw one-shot burst particles
    for (let i = this.bursts.length - 1; i >= 0; i--) {
      const b = this.bursts[i];
      b.x += b.vx;
      b.y += b.vy;
      b.vx *= 0.97;
      b.vy *= 0.97;
      b.alpha -= b.decay;
      if (b.alpha <= 0) {
        this.bursts.splice(i, 1);
        continue;
      }
      ctx.beginPath();
      ctx.arc(b.x, b.y, b.r, 0, Math.PI * 2);
      ctx.fillStyle = b.color + b.alpha.toFixed(3) + ')';
      ctx.fill();
    }

    requestAnimationFrame(() => this.loop());
  }
};

document.addEventListener('DOMContentLoaded', () => {
  const savedTheme = localStorage.getItem('medha_theme');
  if (savedTheme) {
    document.documentElement.setAttribute('data-theme', savedTheme);
  }

  // Initialize subtle background sparkles across the full website
  MedhaSparkles.init();

  // Crisp UI click sound & tactile click-shadow pulse on buttons, sidebar items, and interactive controls
  document.body.addEventListener('click', (e) => {
    const target = e.target.closest('.btn, button, .nav-item, .card, .menu-toggle');
    if (target) {
      target.classList.add('is-clicked');
      setTimeout(() => target.classList.remove('is-clicked'), 240);
    }
    if (e.target.closest('.nav-item')) {
      MedhaSound.play('menu');
    } else if (e.target.closest('.btn, button, .menu-toggle')) {
      MedhaSound.play('click');
    }
  });
});

function toggleTheme() {
  const html = document.documentElement;
  const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
  html.setAttribute('data-theme', next);
  localStorage.setItem('medha_theme', next);
}

function toggleSidebar() {
  const sb = document.getElementById('sidebar');
  if (sb) sb.classList.toggle('open');
}

function togglePassword(inputId, btn) {
  const input = document.getElementById(inputId);
  if (!input) return;
  if (input.type === 'password') {
    input.type = 'text';
    if (btn) btn.textContent = '🙈';
  } else {
    input.type = 'password';
    if (btn) btn.textContent = '👁️';
  }
}

async function sendAIRequest(formData, apiUrl) {
  const res = await fetch(apiUrl, { method: 'POST', body: formData });
  return await res.json();
}
