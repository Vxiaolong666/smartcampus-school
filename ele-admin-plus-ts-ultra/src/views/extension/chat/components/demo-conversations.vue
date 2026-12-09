<template>
  <page-grid class="ele-chat-wrapper" style="display: block">
    <ele-card bordered header="对话列表">
      <chat-conversations
        :items="items"
        v-model:active="active"
        style="
          border: 1px solid var(--el-border-color);
          border-radius: 6px;
          padding: 0 0 12px 0;
          max-width: 320px;
        "
      />
    </ele-card>
    <ele-card bordered header="操作菜单">
      <chat-conversations
        :items="items"
        v-model:active="active2"
        :dropdownItems="dropdownItems"
        style="
          border: 1px solid var(--el-border-color);
          border-radius: 6px;
          padding: 0 0 12px 0;
          max-width: 320px;
        "
      />
    </ele-card>
    <ele-card bordered header="展开折叠">
      <chat-conversations
        :items="items2"
        v-model:expanded-keys="expandedKeys"
        class="demo-conversation-list"
      >
        <template #conversationItem="{ item }: { item: MyConversationItem }">
          <span v-if="item.group || item.children">{{ item.label }}</span>
          <div v-else style="display: flex; align-items: center">
            <img :src="item.avatar" style="height: 38px; border-radius: 50%" />
            <div style="margin: 0 0 0 12px">
              <div>{{ item.label }}</div>
              <div></div>
            </div>
          </div>
        </template>
      </chat-conversations>
    </ele-card>
  </page-grid>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import { ChatConversations } from 'ele-admin-plus/es/ele-chat/components/index';
  import type { ConversationItem } from 'ele-admin-plus/es/ele-chat/types';
  import PageGrid from '@/views/extension/components/page-grid.vue';
  import {
    EditOutlined,
    PinOutlined,
    ShareOutlined,
    ControlOutlined,
    DeleteOutlined
  } from '@/components/icons';

  /** 对话列表数据 */
  const items = ref<ConversationItem[]>([
    {
      key: 'today',
      label: '今天',
      group: true,
      children: [{ key: '1', label: '如何快速安装和导入组件' }]
    },
    {
      key: 'yesterday',
      label: '昨天',
      group: true,
      children: [
        { key: '2', label: 'EleAdminPlus可以做什么?' },
        { key: '3', label: 'EleAdminPlus新增了哪些组件?' }
      ]
    }
  ]);

  /** 对话列表选中 */
  const active = ref<string>('1');

  /** 对话列表选中 */
  const active2 = ref<string>('1');

  const dropdownItems = (item: ConversationItem) => {
    if (item.children != null) {
      return;
    }
    return [
      {
        title: '重命名',
        command: 'rename',
        icon: EditOutlined
      },
      {
        title: '置顶此对话',
        command: 'pin',
        icon: PinOutlined
      },
      {
        title: '分享此对话',
        command: 'chare',
        icon: ShareOutlined,
        iconStyle: { transform: 'scale(0.88)' }
      },
      {
        title: '批量管理',
        command: 'manage',
        icon: ControlOutlined,
        iconStyle: { transform: 'scale(0.96)' }
      },
      {
        title: '删除此对话',
        command: 'delete',
        icon: DeleteOutlined,
        iconStyle: { transform: 'scale(0.92)' },
        divided: true,
        danger: true
      }
    ];
  };

  /** 对话列表数据扩展 */
  interface MyConversationItem extends Omit<ConversationItem, 'children'> {
    children?: MyConversationItem[];
    /** 头像 */
    avatar?: string;
  }

  /** 对话列表数据2 */
  const items2 = ref<MyConversationItem[]>([
    {
      key: '1',
      label: '客户朋友',
      children: [
        {
          key: '1-1',
          label: '华强集团赵总',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/5079a6bc43b64bf2b86b87275dfaf7a2.jpg'
        },
        {
          key: '1-2',
          label: '红润资本王董',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/db6740d4bb6e4938a8ce502a6af4554d.jpg'
        },
        {
          key: '1-3',
          label: '多管局刘处长',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/a9e7971f1b084cf1a69544ae984ee9f7.jpg'
        },
        {
          key: '1-4',
          label: '商务部郭主任',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/2f5d639d26e0478ea50935edde4fd229.jpg'
        },
        {
          key: '1-5',
          label: '发改委高厅长',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/6389dd41857b499a93ce3c5ce050da45.jpg'
        }
      ]
    },
    {
      key: '2',
      label: '部门同事',
      children: [
        {
          key: '2-1',
          label: '前端 - 李明轩',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/da9cb7ee91c04dedb462aebaa9321e15.jpg'
        },
        {
          key: '2-2',
          label: '前端 - 张雨桐',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/5f5d6d56e4a74744906c542685770c28.jpg'
        },
        {
          key: '2-3',
          label: 'Java - 冯浩然',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/15528efcdd1042ad8fce23d0f36905df.jpg'
        },
        {
          key: '2-4',
          label: '测试 - 陈思颖',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/bc90af738f2641abb497092781055030.jpg'
        },
        {
          key: '2-5',
          label: 'UI - 刘子涵',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/0e88d170dc284263898422dba5de257c.jpg'
        }
      ]
    },
    {
      key: '3',
      label: '大学同学',
      children: [
        {
          key: '3-1',
          label: '杨晨曦',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/14a5f30c639b450c9ac7c01bb18b26b5.jpg'
        },
        {
          key: '3-2',
          label: '黄俊杰',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/d67c079e3f41407c826ef9a110145d49.jpg'
        },
        {
          key: '3-3',
          label: '赵婉婷',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/b8f43e929d6048a7b6354b0fe4fae440.jpg'
        },
        {
          key: '3-4',
          label: '周宇航',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/1ba37747d5014a5e9f6f0de5771326c9.jpg'
        },
        {
          key: '3-5',
          label: '吴欣怡',
          avatar:
            'http://v2.eleadmin.com/api/file/20220722/8da9136eed1f41cb8d4907cb77199ca5.jpg'
        }
      ]
    }
  ]);

  /** 对话列表展开 */
  const expandedKeys = ref(['1']);
</script>

<style lang="scss" scoped>
  .demo-conversation-list {
    border: 1px solid var(--el-border-color);
    border-radius: 6px;
    padding: 8px 0;
    height: 440px;
    max-width: 320px;
    overflow: auto;

    :deep(.ele-chat-conversation.is-parent > .ele-chat-conversation-body) {
      position: sticky;
      top: -8px;
      z-index: 9;
      backdrop-filter: blur(4px);

      &:not(:hover) {
        background: var(--ele-skin-bg-card, var(--el-bg-color));
      }

      & + .ele-chat-conversations {
        z-index: 8;
      }
    }
  }
</style>
