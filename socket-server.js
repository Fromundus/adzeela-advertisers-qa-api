const { Server } = require("socket.io");

const io = new Server(6001, {
  cors: {
    origin: "*", // Allow all origins for CORS
    methods: ["GET", "POST"], // Allowed methods
  },
});

io.on("connection", (socket) => {
  console.log("A user connected to the Socket.IO server");

  socket.on("disconnect", () => {
    console.log("A user disconnected");
  });
});

console.log("Socket.IO server running on http://localhost:6001");
