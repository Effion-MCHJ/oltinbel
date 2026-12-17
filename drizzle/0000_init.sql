CREATE TABLE "Content" ("id" TEXT PRIMARY KEY NOT NULL, "kind" TEXT NOT NULL, "data" TEXT NOT NULL);
--> statement-breakpoint
CREATE INDEX "Content_kind_idx" ON "Content"("kind");
--> statement-breakpoint
CREATE TABLE "Booking" ("id" TEXT PRIMARY KEY NOT NULL, "createdAt" TEXT NOT NULL, "status" TEXT NOT NULL DEFAULT 'Новая', "data" TEXT NOT NULL, "bitrix" TEXT NOT NULL, "telegram" TEXT NOT NULL);
--> statement-breakpoint
CREATE INDEX "Booking_createdAt_idx" ON "Booking"("createdAt");
--> statement-breakpoint
CREATE TABLE "RateLimit" ("id" TEXT PRIMARY KEY NOT NULL, "count" INTEGER NOT NULL, "until" INTEGER NOT NULL);
--> statement-breakpoint
CREATE INDEX "RateLimit_until_idx" ON "RateLimit"("until");
