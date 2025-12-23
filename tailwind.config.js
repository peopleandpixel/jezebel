/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./templates/**/*.latte",
    "./src/**/*.php",
    "./frontend/**/*.{js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {},
  },
  plugins: [
    require('daisyui'),
  ],
  daisyui: {
    themes: [
      {
        jezebel: {
          "primary": "#2d8a6e",    // Teal/Green from dress
          "secondary": "#e6c25d",  // Gold/Yellow from trim
          "accent": "#f4f1d6",     // Beige/Light Yellow from background/skin
          "neutral": "#1a1a1a",    // Black from hair
          "base-100": "#ffffff",   // White
          "base-200": "#f8f9fa",
          "base-300": "#f1f3f5",
          "info": "#3abff8",
          "success": "#36d399",
          "warning": "#fbbd23",
          "error": "#f87272",
        },
      },
      "light",
      "dark",
    ],
  },
}
