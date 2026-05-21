import express from "express";
import path from "path";
import { createServer as createViteServer } from "vite";

async function startServer() {
  const app = express();
  const PORT = 3000;

  // Support JSON and URL encoded body parameters for mocks
  app.use(express.json());
  app.use(express.urlencoded({ extended: true }));

  // API Health Indicator
  app.get("/api/health", (req, res) => {
    res.json({ status: "alive", system: "GlobeTrek Pathways CRM System" });
  });

  // Mock Redirects for Native PHP Posts if client JS bypasses
  app.post("/login.php", (req, res) => {
    console.log("Mocking PHP Login:", req.body);
    // Simulate ok transition
    res.redirect("/dashboard/index.html");
  });

  app.post("/register.php", (req, res) => {
    console.log("Mocking PHP Registration:", req.body);
    res.redirect("/dashboard/index.html");
  });

  app.post("/apply.php", (req, res) => {
    console.log("Mocking PHP Application:", req.body);
    res.redirect("/dashboard/index.html");
  });

  app.post("/payments.php", (req, res) => {
    console.log("Mocking PHP Payment Screenshot Submission:", req.body);
    res.redirect("/dashboard/index.html");
  });

  app.post("/update_status.php", (req, res) => {
    console.log("Mocking PHP Admin Case Status Shift:", req.body);
    res.redirect("/dashboard/index.html");
  });

  // Serve static files from root directory directly so all HTML/CSS/JS load perfectly
  app.use(express.static(path.join(process.cwd(), '.')));

  // Fallback to index.html for root or missing elements to maintain SPA integrity
  app.get("/", (req, res) => {
    res.sendFile(path.join(process.cwd(), "index.html"));
  });

  // Bind to port 3000 exclusively
  app.listen(PORT, "0.0.0.0", () => {
    console.log(`=======================================================`);
    console.log(`   GLOBETREK PATHWAYS INTEGRATED SYSTEM ONLINE        `);
    console.log(`   Local Server Portal running at: http://localhost:3000`);
    console.log(`=======================================================`);
  });
}

startServer();
