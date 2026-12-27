(function initBrandThemeVars() {
  function hexToRgb(hex) {
    const clean = String(hex || "#B05063").replace("#", "").trim();
    const full = clean.length === 3 ? clean.split("").map(c => c + c).join("") : clean;
    const num = parseInt(full, 16);
    if (Number.isNaN(num) || full.length !== 6) return [176, 80, 99];
    return [(num >> 16) & 255, (num >> 8) & 255, num & 255];
  }

  function rgbToHex(rgb) {
    return "#" + rgb.map(v => Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, "0")).join("").toUpperCase();
  }

  function mixArr(rgb1, rgb2, weight2) {
    const w1 = 1 - weight2;
    return [
      Math.round(rgb1[0] * w1 + rgb2[0] * weight2),
      Math.round(rgb1[1] * w1 + rgb2[1] * weight2),
      Math.round(rgb1[2] * w1 + rgb2[2] * weight2)
    ];
  }

  function mix(rgb1, rgb2, weight2) {
    return mixArr(rgb1, rgb2, weight2).join(" ");
  }

  function luminance(rgb) {
    const [r, g, b] = rgb.map(v => {
      const s = v / 255;
      return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
  }

  window.deriveCardHex = function(bgHex, primaryHex) {
    const bg = hexToRgb(bgHex || "#FAF7F2");
    const p = hexToRgb(primaryHex || "#B05063");
    const white = [255, 255, 255];
    const lum = luminance(bg);
    if (lum < 0.35) return rgbToHex(mixArr(mixArr(bg, white, 0.075), p, 0.035));
    if (lum >= 0.90) return rgbToHex(mixArr(mixArr(bg, white, 0.72), p, 0.02));
    return rgbToHex(mixArr(mixArr(bg, white, 0.54), p, 0.03));
  };

  function ensureDynamicThemeStyle() {
    let styleEl = document.getElementById("brandThemeDynamicCss");
    if (!styleEl) {
      styleEl = document.createElement("style");
      styleEl.id = "brandThemeDynamicCss";
      document.head.appendChild(styleEl);
    }
    styleEl.textContent = `
      input:not([type="color"]):not([type="checkbox"]):not([type="radio"]):not([type="file"]),
      select,
      textarea {
        background-color: rgb(var(--brand-card-rgb));
        color: rgb(var(--brand-ink-rgb));
      }
      select option {
        background-color: rgb(var(--brand-card-rgb));
        color: rgb(var(--brand-ink-rgb));
      }
      input::placeholder,
      textarea::placeholder {
        color: rgb(var(--brand-stone-400-rgb));
      }
      html[data-card-dark="true"] .text-blush-600,
      html[data-card-dark="true"] .text-blush-700 {
        color: rgb(var(--brand-accent-ink-rgb)) !important;
      }
      html[data-card-dark="true"] .bg-white .text-blush-700,
      html[data-card-dark="true"] .bg-white .text-blush-800 {
        color: rgb(var(--brand-800-rgb)) !important;
      }
      html[data-card-dark="true"] .bg-amber-50,
      html[data-card-dark="true"] .bg-amber-50\\/60,
      html[data-card-dark="true"] .bg-amber-100 {
        background-color: rgba(180, 120, 24, 0.22) !important;
        border-color: rgba(245, 158, 11, 0.35) !important;
        color: #FDE68A !important;
      }
      html[data-card-dark="true"] .text-amber-800,
      html[data-card-dark="true"] .text-amber-900 {
        color: #FDE68A !important;
      }
      html[data-card-dark="true"] .bg-rose-50,
      html[data-card-dark="true"] .bg-rose-50\\/70,
      html[data-card-dark="true"] .bg-rose-100 {
        background-color: rgba(190, 48, 72, 0.22) !important;
        border-color: rgba(244, 63, 94, 0.35) !important;
        color: #FECDD3 !important;
      }
      html[data-card-dark="true"] .text-rose-600,
      html[data-card-dark="true"] .text-rose-700 {
        color: #FDA4AF !important;
      }
      html[data-card-dark="true"] .bg-emerald-50,
      html[data-card-dark="true"] .bg-emerald-50\\/70 {
        background-color: rgba(16, 120, 82, 0.22) !important;
        border-color: rgba(52, 211, 153, 0.35) !important;
        color: #A7F3D0 !important;
      }
      html[data-card-dark="true"] .text-emerald-800,
      html[data-card-dark="true"] .text-emerald-900 {
        color: #A7F3D0 !important;
      }
    `;
  }

  window.applyBrandTheme = function(primaryHex, bgHex, cardHex) {
    const p = hexToRgb(primaryHex || "#B05063");
    const bg = hexToRgb(bgHex || "#FAF7F2");
    const resolvedCardHex = cardHex || window.deriveCardHex(bgHex || "#FAF7F2", primaryHex || "#B05063");
    const c = hexToRgb(resolvedCardHex);
    const white = [255, 255, 255];
    const black = [20, 14, 12];

    const cardIsDark = luminance(c) < 0.38;
    const ink = cardIsDark ? mixArr([246, 243, 240], p, 0.04) : mixArr([33, 25, 21], p, 0.05);
    const inkSoft = mixArr(ink, c, 0.16);
    const accentInk = cardIsDark ? mixArr(p, white, 0.45) : mixArr(p, black, 0.22);

    const root = document.documentElement.style;
    document.documentElement.setAttribute("data-card-dark", cardIsDark ? "true" : "false");

    root.setProperty("--brand-bg-rgb", bg.join(" "));
    root.setProperty("--brand-card-rgb", c.join(" "));
    root.setProperty("--brand-ink-rgb", ink.join(" "));
    root.setProperty("--brand-ink-soft-rgb", inkSoft.join(" "));
    root.setProperty("--brand-accent-ink-rgb", accentInk.join(" "));

    root.setProperty("--brand-50-rgb", mix(p, c, cardIsDark ? 0.82 : 0.91));
    root.setProperty("--brand-100-rgb", mix(p, c, cardIsDark ? 0.70 : 0.82));
    root.setProperty("--brand-200-rgb", mix(p, c, cardIsDark ? 0.52 : 0.66));
    root.setProperty("--brand-500-rgb", mix(p, white, 0.16));
    root.setProperty("--brand-600-rgb", p.join(" "));
    root.setProperty("--brand-700-rgb", mix(p, black, 0.22));
    root.setProperty("--brand-800-rgb", mix(p, black, 0.36));
    root.setProperty("--brand-900-rgb", mix(p, black, 0.54));

    root.setProperty("--brand-stone-50-rgb", mix(c, cardIsDark ? white : ink, cardIsDark ? 0.045 : 0.032));
    root.setProperty("--brand-stone-100-rgb", mix(c, cardIsDark ? white : ink, cardIsDark ? 0.085 : 0.062));
    root.setProperty("--brand-stone-200-rgb", mix(c, cardIsDark ? white : ink, cardIsDark ? 0.14 : 0.125));
    root.setProperty("--brand-stone-300-rgb", mix(c, cardIsDark ? white : ink, cardIsDark ? 0.22 : 0.21));
    root.setProperty("--brand-stone-400-rgb", mix(c, ink, 0.45));
    root.setProperty("--brand-stone-500-rgb", mix(c, ink, 0.62));
    root.setProperty("--brand-stone-600-rgb", mix(c, ink, 0.74));
    root.setProperty("--brand-stone-700-rgb", mix(c, ink, 0.84));

    root.setProperty("--brand-sage-50-rgb", cardIsDark ? "26 48 36" : "242 247 244");
    root.setProperty("--brand-sage-100-rgb", cardIsDark ? "34 64 47" : "223 237 228");
    root.setProperty("--brand-sage-200-rgb", cardIsDark ? "48 92 66" : "195 224 206");
    root.setProperty("--brand-sage-600-rgb", "73 122 91");
    root.setProperty("--brand-sage-700-rgb", cardIsDark ? "134 224 168" : "57 98 72");

    ensureDynamicThemeStyle();
  };

  const s = (window.__INITIAL_STATE__ && window.__INITIAL_STATE__.storeSetup) || {};
  const primaryHex = s.themePrimaryHex || "#B05063";
  const bgHex = s.themeBgHex || "#FAF7F2";
  const cardHex = s.themeCardHex || window.deriveCardHex(bgHex, primaryHex);
  window.applyBrandTheme(primaryHex, bgHex, cardHex);
})();

tailwind.config = {
  theme: {
    extend: {
      fontFamily: {
        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
        display: ['"Playfair Display"', 'Georgia', 'serif'],
        mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace']
      },
      colors: {
        cream: 'rgb(var(--brand-bg-rgb) / <alpha-value>)',
        card: 'rgb(var(--brand-card-rgb) / <alpha-value>)',
        ink: {
          DEFAULT: 'rgb(var(--brand-ink-rgb) / <alpha-value>)',
          soft: 'rgb(var(--brand-ink-soft-rgb) / <alpha-value>)'
        },
        blush: {
          50: 'rgb(var(--brand-50-rgb) / <alpha-value>)',
          100: 'rgb(var(--brand-100-rgb) / <alpha-value>)',
          200: 'rgb(var(--brand-200-rgb) / <alpha-value>)',
          500: 'rgb(var(--brand-500-rgb) / <alpha-value>)',
          600: 'rgb(var(--brand-600-rgb) / <alpha-value>)',
          700: 'rgb(var(--brand-700-rgb) / <alpha-value>)',
          800: 'rgb(var(--brand-800-rgb) / <alpha-value>)',
          900: 'rgb(var(--brand-900-rgb) / <alpha-value>)'
        },
        stone: {
          50: 'rgb(var(--brand-stone-50-rgb) / <alpha-value>)',
          100: 'rgb(var(--brand-stone-100-rgb) / <alpha-value>)',
          200: 'rgb(var(--brand-stone-200-rgb) / <alpha-value>)',
          300: 'rgb(var(--brand-stone-300-rgb) / <alpha-value>)',
          400: 'rgb(var(--brand-stone-400-rgb) / <alpha-value>)',
          500: 'rgb(var(--brand-stone-500-rgb) / <alpha-value>)',
          600: 'rgb(var(--brand-stone-600-rgb) / <alpha-value>)',
          700: 'rgb(var(--brand-stone-700-rgb) / <alpha-value>)'
        },
        sage: {
          50: 'rgb(var(--brand-sage-50-rgb) / <alpha-value>)',
          100: 'rgb(var(--brand-sage-100-rgb) / <alpha-value>)',
          200: 'rgb(var(--brand-sage-200-rgb) / <alpha-value>)',
          600: 'rgb(var(--brand-sage-600-rgb) / <alpha-value>)',
          700: 'rgb(var(--brand-sage-700-rgb) / <alpha-value>)'
        },
        espresso: {
          700: '#4B3D36',
          800: '#332823',
          900: '#211915'
        }
      }
    }
  }
};
