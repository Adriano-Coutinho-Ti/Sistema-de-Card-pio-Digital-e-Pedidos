FROM nginx:alpine
# Somente a pasta site/ entra na imagem; docs/ nao e publicada no servidor.
COPY site/ /usr/share/nginx/html/
EXPOSE 80
