import preset from './vendor/filament/support/tailwind.config.preset'

export default {
    presets: [preset],
    content: [
        './app/Filament/**/*.php',
        './app/Livewire/**/*.php',
        './resources/views/**/*.blade.php',
        './vendor/filament/**/*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                brand: {
                    50: '#EEF4FA',
                    100: '#DCE8F4',
                    200: '#B8CFE3',
                    300: '#8FB0D0',
                    400: '#5A85B0',
                    500: '#2F578A',
                    600: '#232F72',
                    700: '#1A2560',
                    800: '#141B4D',
                    900: '#121358',
                    secondary: '#232F72',
                    accent: '#36ADA3',
                },
            },
            fontFamily: {
                sans: ['Cairo', 'Tahoma', 'sans-serif'],
            },
            boxShadow: {
                card: '0 4px 24px rgba(18, 19, 88, 0.08)',
                sidebar: '4px 0 24px rgba(0, 0, 0, 0.12)',
            },
        },
    },
}
