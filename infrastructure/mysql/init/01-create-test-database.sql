-- Runs once, on first start of an empty MySQL volume.
-- The test database is separate so running the test suite never touches local data.
CREATE DATABASE IF NOT EXISTS ceylon_rewards_test
  CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
