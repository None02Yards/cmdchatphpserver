
CC       := gcc
CFLAGS   := -Wall -Wextra -pthread -std=c11
LDFLAGS  := -pthread

# Debug or Release
ifeq ($(BUILD),release)
    CFLAGS += -O2 -DNDEBUG
else
    CFLAGS += -g -DDEBUG
endif

# Paths
SRC_DIR     := src
OBJ_DIR     := build
BIN_DIR     := bin

# Files
TARGET_SERVER := $(BIN_DIR)/server
TARGET_CLIENT := $(BIN_DIR)/client

SRC_SERVER := $(SRC_DIR)/server.c \
               $(SRC_DIR)/client_manager.c \
               $(SRC_DIR)/room_manager.c \
               $(SRC_DIR)/utils.c \
               $(SRC_DIR)/php_bridge.c

SRC_CLIENT := $(SRC_DIR)/client.c \
               $(SRC_DIR)/utils.c

OBJS_SERVER := $(SRC_SERVER:$(SRC_DIR)/%.c=$(OBJ_DIR)/%.o)
OBJS_CLIENT := $(SRC_CLIENT:$(SRC_DIR)/%.c=$(OBJ_DIR)/%.o)

# Default Target
all: prep $(TARGET_SERVER) $(TARGET_CLIENT)
	@echo "✅ Build complete."

# Create directories if missing
prep:
	@mkdir -p $(OBJ_DIR) $(BIN_DIR)

# Server Build
$(TARGET_SERVER): $(OBJS_SERVER)
	$(CC) $(CFLAGS) $^ -o $@ $(LDFLAGS)
	@echo "🚀 Server built → $@"

# Client Build
$(TARGET_CLIENT): $(OBJS_CLIENT)
	$(CC) $(CFLAGS) $^ -o $@ $(LDFLAGS)
	@echo "💬 Client built → $@"

# Object Compilation Rule
$(OBJ_DIR)/%.o: $(SRC_DIR)/%.c
	@mkdir -p $(dir $@)
	$(CC) $(CFLAGS) -c $< -o $@

# Run helpers
run-server: $(TARGET_SERVER)
	@echo "Starting CMDchat-C server..."
	@$(TARGET_SERVER)

run-client: $(TARGET_CLIENT)
	@echo "Starting CMDchat-C client..."
	@$(TARGET_CLIENT)

# Clean
clean:
	@echo "🧹 Cleaning build files..."
	rm -rf $(OBJ_DIR) $(BIN_DIR)
	@echo "Done."

# Rebuild
rebuild: clean all

