FROM postgres:16.16-alpine@sha256:f2f98726820d0342055351c6e9d36e705f5bfffb3dd53ff556325114b08afb6d

# Use Alpine's native privilege-drop helper in place of the bundled Go binary.
RUN apk upgrade --no-cache \
    && apk add --no-cache su-exec \
    && sed -i 's|exec gosu postgres|exec /sbin/su-exec postgres|' /usr/local/bin/docker-entrypoint.sh \
    && grep -q 'exec /sbin/su-exec postgres' /usr/local/bin/docker-entrypoint.sh \
    && rm /usr/local/bin/gosu /usr/local/bin/su-exec
COPY --chmod=755 init.sh /docker-entrypoint-initdb.d/10-app-role.sh
