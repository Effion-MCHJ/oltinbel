CREATE TABLE "Content" ("id" TEXT PRIMARY KEY NOT NULL, "kind" TEXT NOT NULL, "data" TEXT NOT NULL);
CREATE INDEX "Content_kind_idx" ON "Content"("kind");
CREATE TABLE "Booking" ("id" TEXT PRIMARY KEY NOT NULL, "createdAt" TEXT NOT NULL, "status" TEXT NOT NULL DEFAULT 'Новая', "data" TEXT NOT NULL, "bitrix" TEXT NOT NULL, "telegram" TEXT NOT NULL);
CREATE INDEX "Booking_createdAt_idx" ON "Booking"("createdAt");
CREATE TABLE "RateLimit" ("id" TEXT PRIMARY KEY NOT NULL, "count" INTEGER NOT NULL, "until" INTEGER NOT NULL);
CREATE INDEX "RateLimit_until_idx" ON "RateLimit"("until");
