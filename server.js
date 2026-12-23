const { spawn } = require("child_process");
const { existsSync } = require("fs");

function serve() {
  const portablePhp = ".tools/php/php.exe";
  const php = existsSync(portablePhp) ? portablePhp : "php";

  const server = spawn(php, ["-S", "127.0.0.1:8080", "-t", "public"], {
    stdio: "inherit",
    windowsHide: true,
  });

  process.on("exit", () => server.kill());
}

// npm start runs this file directly. In watch mode Rollup calls serve() itself.
if (require.main === module) {
  serve();
}

module.exports = serve;
