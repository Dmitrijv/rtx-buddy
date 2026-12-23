import svelte from "rollup-plugin-svelte";
import resolve from "@rollup/plugin-node-resolve";
import livereload from "rollup-plugin-livereload";
import { terser } from "rollup-plugin-terser";
import typescript from "@rollup/plugin-typescript";
import css from "rollup-plugin-css-only";

const production = !process.env.ROLLUP_WATCH;

if (!production) {
  const serve = require("./server");
  serve();
}

export default {
  input: "src/main.ts",
  output: {
    sourcemap: !production,
    format: "iife",
    name: "app",
    file: "public/build/bundle.js",
  },
  plugins: [
    svelte({ compilerOptions: { dev: !production } }),
    css({ output: "bundle.css" }),
    resolve({ browser: true, dedupe: ["svelte"] }),
    typescript({ sourceMap: !production, inlineSources: !production }),
    !production && livereload("public"),
    production && terser(),
  ],
  watch: { clearScreen: false },
};
