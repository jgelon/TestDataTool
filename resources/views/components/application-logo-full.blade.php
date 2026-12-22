{{-- The full TestDataTool logo with wordmark: login pages, landing page and dashboard (public/logo.svg is the same drawing). --}}
<svg viewBox="0 0 430 120" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="TestDataTool" {{ $attributes }}>
  <defs>
    <!-- Gradients for the Shield / Hexagon Mark -->
    <!-- Top left: Coral / Warm Orange -->
    <linearGradient id="tdt-grad-top-left" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#FF7A30" />
      <stop offset="100%" stop-color="#FF512F" />
    </linearGradient>

    <!-- Top right: Bright Amber/Orange -->
    <linearGradient id="tdt-grad-top-right" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#FF8A00" />
      <stop offset="100%" stop-color="#F24E1E" />
    </linearGradient>

    <!-- Right / Bottom-right side: Cyan / Electric Blue -->
    <linearGradient id="tdt-grad-right-bottom" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#00D2FF" />
      <stop offset="100%" stop-color="#0066FF" />
    </linearGradient>

    <!-- Bottom / Left side: Violet / Blue-Purple -->
    <linearGradient id="tdt-grad-bottom-left" x1="0%" y1="100%" x2="100%" y2="0%">
      <stop offset="0%" stop-color="#7C3AED" />
      <stop offset="100%" stop-color="#2563EB" />
    </linearGradient>

    <!-- Checkmark & Inner T highlight -->
    <linearGradient id="tdt-grad-check" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#00F2FE" />
      <stop offset="100%" stop-color="#4FACFE" />
    </linearGradient>

    <linearGradient id="tdt-grad-accent" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#FF9B26" />
      <stop offset="100%" stop-color="#FF5E3A" />
    </linearGradient>


  </defs>

  <g transform="translate(10, 10)">
    <!-- Top-left facet -->
    <path d="M 50 12 L 15 32 L 15 50 L 50 25 Z" fill="url(#tdt-grad-top-left)" />

    <!-- Top-right facet -->
    <path d="M 50 12 L 85 32 L 85 50 L 50 25 Z" fill="url(#tdt-grad-top-right)" />

    <!-- Right facet -->
    <path d="M 85 50 L 85 75 L 50 95 L 50 78 L 74 64 L 74 50 Z" fill="url(#tdt-grad-right-bottom)" />

    <!-- Bottom-left facet -->
    <path d="M 15 50 L 15 75 L 50 95 L 50 78 L 26 64 L 26 50 Z" fill="url(#tdt-grad-bottom-left)" />

    <!-- The 'T' Upper Bar -->
    <path d="M 28 36 L 72 36 L 72 45 L 57 45 L 57 56 L 43 56 L 43 45 L 28 45 Z" fill="url(#tdt-grad-accent)" />

    <!-- Stem Base Connection -->
    <path d="M 43 56 L 49 63 L 57 63 L 57 78 L 43 78 Z" fill="#2563EB" opacity="0.8" />

    <!-- Test Validation Checkmark -->
    <path d="M 33 55 L 47 69 L 75 41 L 69 35 L 47 57 L 39 49 Z" fill="url(#tdt-grad-check)" />

    <!-- Node Dots (Data Points) -->
    <circle cx="50" cy="12" r="3.5" fill="#FFA552" />
    <circle cx="15" cy="50" r="3.5" fill="#FF5E3A" />
    <circle cx="85" cy="50" r="3.5" fill="#00D2FF" />
    <circle cx="50" cy="95" r="3.5" fill="#7C3AED" />
    <circle cx="47" cy="69" r="2.5" fill="#FFFFFF" />
    <circle cx="75" cy="41" r="2.5" fill="#00F2FE" />
    

    <g transform="translate(112, 12)" style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif">
      <text x="0" y="42" font-size="42" font-weight="800" letter-spacing="0.03em" class="fill-slate-900 dark:fill-slate-50">TestDataTool</text>
      <text x="2" y="66" font-size="14.5" font-weight="600" letter-spacing="0.14em" class="fill-slate-500 dark:fill-slate-400">TEST DATA MANAGEMENT</text>
    </g>
  </g>
</svg>
