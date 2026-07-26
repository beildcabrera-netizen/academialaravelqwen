/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.tsx',
        './resources/**/*.ts',
    ],
    theme: {
        extend: {
            colors: {
                primary: {
                    50: '#F3EEFF',
                    100: '#DBCFFF',
                    200: '#C4ADFF',
                    300: '#AD8BFF',
                    400: '#9569FF',
                    500: '#6236FF',
                    600: '#5220E6',
                    700: '#4212CC',
                    800: '#3208B3',
                    900: '#220099',
                },
                danger: {
                    50: '#FFF1F1',
                    100: '#FFD4D4',
                    200: '#FFB3B3',
                    300: '#FF8080',
                    400: '#FF4D4D',
                    500: '#FF3333',
                    600: '#E60000',
                    700: '#CC0000',
                    800: '#B30000',
                    900: '#990000',
                },
                success: {
                    50: '#E6FFF5',
                    100: '#B3FFE3',
                    200: '#80FFD1',
                    300: '#4DFFBF',
                    400: '#36D99C',
                    500: '#22C585',
                    600: '#1AA36B',
                    700: '#128052',
                    800: '#0A5E39',
                    900: '#023B20',
                },
                info: {
                    50: '#F0F9FF',
                    100: '#D6EEFF',
                    200: '#BDE3FF',
                    300: '#A3D8FF',
                    400: '#80CFFF',
                    500: '#5CBFFF',
                    600: '#3399FF',
                    700: '#0073FF',
                    800: '#005ACC',
                    900: '#004199',
                },
            },
            fontFamily: {
                sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
            width: {
                sidebar: '270px',
            },
        },
    },
    plugins: [],
};
