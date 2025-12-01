/** @type {import('tailwindcss').Config} */
export default {
    content: [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./resources/**/*.vue",
    ],
    safelist: [
        "hidden",
        "flex",
        "inset-0",
        "bg-black",
        "bg-opacity-50",
        "items-center",
        "justify-center",
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ["Instrument Sans", "ui-sans-serif", "system-ui"],
            },
        },
    },
    plugins: [],
};
