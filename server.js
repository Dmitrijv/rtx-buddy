const { spawn } = require("child_process");
const { existsSync } = require("fs");

function serve() {
  const php = existsSync(".tools/php/php.exe") ? ".tools/php/php.exe" : "php";
  const server = spawn(php, ["-S", "127.0.0.1:8080", "-t", "public"], {
    stdio: "inherit",
    windowsHide: true,
  });
  process.on("exit", () => server.kill());
}

if (require.main === module) serve();
module.exports = serve;
