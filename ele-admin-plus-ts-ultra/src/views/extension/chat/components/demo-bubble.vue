<template>
  <page-grid
    class="ele-chat-wrapper"
    style="display: block; --ele-chat-bubble-avatar-padding: 0px"
  >
    <ele-card bordered header="气泡组件">
      <ChatBubble
        :item="{
          content: '消息内容消息内容',
          header: '管理员',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg'
        }"
      />
      <ChatBubble
        :item="{
          content: '仅头像和消息内容',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg'
        }"
      />
      <ChatBubble :item="{ content: '仅消息内容，无头像和昵称' }" />
      <ChatBubble
        :item="{
          content: '右侧消息内容',
          header: '管理员',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg',
          placement: 'end'
        }"
      />
      <ChatBubble
        :item="{
          content: '仅头像和消息内容',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg',
          placement: 'end'
        }"
      />
      <ChatBubble
        :item="{
          content: '边框风格消息气泡',
          header: '管理员',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg'
        }"
        style="
          --ele-chat-bubble-border: 1px solid var(--el-border-color-light);
          --ele-chat-bubble-bg: transparent;
        "
      />
      <ChatBubble
        :item="{
          content: '阴影风格消息气泡',
          header: '管理员',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg'
        }"
        style="
          --ele-chat-bubble-border: 1px solid var(--el-border-color-extra-light);
          --ele-chat-bubble-bg: var(--el-bg-color);
          --ele-chat-bubble-shadow: var(--el-box-shadow-lighter);
        "
      />
      <ChatBubble
        :item="{
          reasoning:
            '用户发来消息“你好”，我应该用友好和亲切的语气表达欢迎和问候。',
          content: '您好！很高兴见到您呢！有什么可以帮助您的吗？',
          header: '管理员',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg'
        }"
        thoughtText="已深度思考"
        style="margin: 0"
      />
    </ele-card>
    <ele-card bordered header="气泡加载中">
      <div style="margin-bottom: 16px">带头像和昵称</div>
      <ChatBubble
        :item="{
          content: '',
          header: '管理员',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg',
          status: 'loading'
        }"
      />
      <div style="margin-bottom: 16px">仅头像无昵称</div>
      <ChatBubble
        :item="{
          content: '',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg',
          status: 'loading'
        }"
      />
      <div style="margin-bottom: 16px">仅加载图标</div>
      <ChatBubble :item="{ content: '', status: 'loading' }" />
    </ele-card>
    <ele-card bordered header="气泡底部按钮">
      <ChatBubble
        :item="{
          content: '消息内容消息内容消息内容',
          header: '管理员',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg',
          placement: 'end'
        }"
      >
        <template #itemFooter>
          <BubbleTool :icon="CopyOutlined" tooltip="复制" />
          <BubbleTool :icon="ShareOutlined" tooltip="分享" />
          <BubbleTool
            :icon="SoundOutlined"
            :iconStyle="{ transform: 'scale(1.1)' }"
            tooltip="朗读"
          />
          <BubbleTool :icon="DeleteOutlined" tooltip="删除" />
        </template>
      </ChatBubble>
      <ChatBubble
        :item="{
          content: '消息内容消息内容消息内容',
          header: '管理员',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg'
        }"
      >
        <template #itemFooter>
          <BubbleTool :icon="CopyOutlined" tooltip="复制" />
          <BubbleTool :icon="ShareOutlined" tooltip="分享" />
          <BubbleTool
            :icon="SoundOutlined"
            :iconStyle="{ transform: 'scale(1.1)' }"
            tooltip="朗读"
          />
          <BubbleTool :icon="DeleteOutlined" tooltip="删除" />
        </template>
      </ChatBubble>
      <ChatBubble
        :item="{
          content: '边框风格的底部操作按钮',
          header: '管理员',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg',
          placement: 'end'
        }"
        style="
          --ele-chat-bubble-gap: 8px;
          --ele-chat-bubble-tool-gap: 8px;
          --ele-chat-bubble-tool-size: 22px;
          --ele-chat-bubble-tool-font-size: 12px;
          --ele-chat-bubble-tool-radius: var(--el-border-radius-base);
          --ele-chat-bubble-tool-border: 1px solid
            var(--el-border-color-lighter);
          --ele-chat-bubble-tool-hover-border: 1px solid var(--el-border-color);
        "
      >
        <template #itemFooter>
          <BubbleTool :icon="CopyOutlined" tooltip="复制" />
          <BubbleTool :icon="ShareOutlined" tooltip="分享" />
          <BubbleTool
            :icon="SoundOutlined"
            :iconStyle="{ transform: 'scale(1.1)' }"
            tooltip="朗读"
          />
          <BubbleTool :icon="DeleteOutlined" tooltip="删除" />
        </template>
      </ChatBubble>
      <ChatBubble
        :item="{
          content: '边框风格的底部操作按钮',
          header: '管理员',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg'
        }"
        style="
          --ele-chat-bubble-gap: 8px;
          --ele-chat-bubble-tool-gap: 8px;
          --ele-chat-bubble-tool-size: 22px;
          --ele-chat-bubble-tool-font-size: 12px;
          --ele-chat-bubble-tool-radius: var(--el-border-radius-base);
          --ele-chat-bubble-tool-border: 1px solid
            var(--el-border-color-lighter);
          --ele-chat-bubble-tool-hover-border: 1px solid var(--el-border-color);
          margin: 0;
        "
      >
        <template #itemFooter>
          <BubbleTool :icon="CopyOutlined" tooltip="复制" />
          <BubbleTool :icon="ShareOutlined" tooltip="分享" />
          <BubbleTool
            :icon="SoundOutlined"
            :iconStyle="{ transform: 'scale(1.1)' }"
            tooltip="朗读"
          />
          <BubbleTool :icon="DeleteOutlined" tooltip="删除" />
        </template>
      </ChatBubble>
    </ele-card>
    <ele-card bordered header="气泡消息类型">
      <ChatBubble
        :item="{
          header: '管理员',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg'
        }"
      >
        <template #itemBodyBottom>
          <img
            src="http://v2.eleadmin.com/api/file/thumbnail/20220722/7539f0f90c4749cbbb56b111e2b8d6af.jpg"
            style="
              width: 238px;
              max-width: 100%;
              border-radius: var(--el-border-radius-base);
              cursor: zoom-in;
            "
          />
        </template>
      </ChatBubble>
      <ChatBubble
        :item="{
          header: '管理员',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg'
        }"
      >
        <template #itemBodyBottom>
          <div
            style="
              background: #fa9c3b;
              border-radius: var(--el-border-radius-base);
              padding: 0 10px;
              width: 200px;
              max-width: 100%;
              cursor: pointer;
            "
          >
            <div style="color: #fff; display: flex; align-items: center">
              <div
                style="
                  font-size: 40px;
                  transform: scaleX(0.84);
                  margin: 0 0 0 -6px;
                "
              >
                🧧
              </div>
              <div>恭喜发财，大吉大利</div>
            </div>
            <div
              style="
                color: rgba(255, 255, 255, 0.9);
                font-size: 11px;
                padding: 4px 2px;
                border-top: 1px solid rgba(255, 255, 255, 0.4);
              "
            >
              红包消息
            </div>
          </div>
        </template>
      </ChatBubble>
      <ChatBubble
        :item="{
          header: '管理员',
          avatar: 'https://cdn.eleadmin.com/20200610/avatar.jpg'
        }"
      >
        <template #itemBodyBottom>
          <div
            style="
              background: var(--el-bg-color-overlay);
              border: 1px solid var(--el-border-color);
              border-radius: var(--el-border-radius-base);
              padding: 0 10px;
              width: 220px;
              max-width: 100%;
              cursor: pointer;
            "
          >
            <div style="display: flex; align-items: center; padding: 12px 0">
              <img src="@/assets/logo.svg" style="height: 36px" />
              <div style="flex: 1; overflow: hidden; margin-left: 6px">
                <div>EleAdmin后台管理模板</div>
                <div
                  style="
                    color: var(--el-text-color-secondary);
                    font-size: 12px;
                    overflow: hidden;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                    margin-top: 2px;
                  "
                >
                  通用型后台管理模板，界面美观、开箱即用
                </div>
              </div>
            </div>
            <div
              style="
                color: var(--el-text-color-placeholder);
                font-size: 11px;
                padding: 4px 2px;
                border-top: 1px solid var(--el-border-color-light);
              "
            >
              网页链接
            </div>
          </div>
          <div
            style="
              font-size: 11px;
              color: var(--el-text-color-secondary);
              padding: 2px 8px 2px 4px;
              background: var(--el-fill-color);
              border-radius: 4px;
              margin-top: 8px;
            "
          >
            🌐来自浏览器
          </div>
        </template>
      </ChatBubble>
      <div
        style="
          font-size: 12px;
          color: var(--el-text-color-secondary);
          padding: 2px 8px;
          background: var(--el-fill-color);
          border-radius: 4px;
          width: max-content;
          margin: 0 auto 12px auto;
        "
      >
        你撤回了一条消息
      </div>
    </ele-card>
  </page-grid>
</template>

<script lang="ts" setup>
  import {
    ChatBubble,
    BubbleTool
  } from 'ele-admin-plus/es/ele-chat/components/index';
  import {
    CopyOutlined,
    ShareOutlined,
    SoundOutlined,
    DeleteOutlined
  } from '@/components/icons';
  import PageGrid from '@/views/extension/components/page-grid.vue';
</script>
