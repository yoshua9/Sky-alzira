FROM node:20-alpine

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm install

COPY . .

EXPOSE 5173

# Runs Vite's dev server, not a production build — see README for why: this
# mirrors the actual local dev workflow exactly (no separate build/static-serve
# toolchain to maintain), which fits a take-home demo package better than a
# production-grade nginx setup would.
CMD ["npm", "run", "dev", "--", "--host", "0.0.0.0", "--port", "5173"]
