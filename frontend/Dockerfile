# syntax=docker/dockerfile:1
FROM node:20-alpine AS build

WORKDIR /app

RUN corepack enable && yarn --version

COPY package.json ./
RUN yarn install --network-timeout 600000

COPY . .

ARG REACT_APP_API_URL=/api
ENV REACT_APP_API_URL=$REACT_APP_API_URL \
    CI=false \
    NODE_OPTIONS=--max_old_space_size=4096

RUN yarn build

FROM nginx:1.27-alpine
COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/build /usr/share/nginx/html
EXPOSE 80
HEALTHCHECK --interval=10s --timeout=5s --retries=5 CMD wget -q -O /dev/null http://127.0.0.1/ || exit 1
