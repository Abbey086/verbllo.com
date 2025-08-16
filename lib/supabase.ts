import { createClient } from "@supabase/supabase-js"

const supabaseUrl = process.env.NEXT_PUBLIC_SUPABASE_URL || ""
const supabaseAnonKey = process.env.NEXT_PUBLIC_SUPABASE_ANON_KEY || ""

export const supabase = createClient(supabaseUrl, supabaseAnonKey)

export type Database = {
  public: {
    Tables: {
      profiles: {
        Row: {
          id: string
          username: string
          full_name: string | null
          bio: string | null
          avatar_url: string | null
          created_at: string
          updated_at: string
        }
        Insert: {
          id: string
          username: string
          full_name?: string | null
          bio?: string | null
          avatar_url?: string | null
          created_at?: string
          updated_at?: string
        }
        Update: {
          id?: string
          username?: string
          full_name?: string | null
          bio?: string | null
          avatar_url?: string | null
          created_at?: string
          updated_at?: string
        }
      }
      stories: {
        Row: {
          id: string
          title: string
          description: string | null
          genre: string
          tags: string[]
          status: "draft" | "published" | "completed"
          author_id: string
          created_at: string
          updated_at: string
          view_count: number
          like_count: number
        }
        Insert: {
          id?: string
          title: string
          description?: string | null
          genre: string
          tags?: string[]
          status?: "draft" | "published" | "completed"
          author_id: string
          created_at?: string
          updated_at?: string
          view_count?: number
          like_count?: number
        }
        Update: {
          id?: string
          title?: string
          description?: string | null
          genre?: string
          tags?: string[]
          status?: "draft" | "published" | "completed"
          author_id?: string
          created_at?: string
          updated_at?: string
          view_count?: number
          like_count?: number
        }
      }
      chapters: {
        Row: {
          id: string
          story_id: string
          title: string
          content: string
          chapter_number: number
          word_count: number
          created_at: string
          updated_at: string
        }
        Insert: {
          id?: string
          story_id: string
          title: string
          content: string
          chapter_number: number
          word_count?: number
          created_at?: string
          updated_at?: string
        }
        Update: {
          id?: string
          story_id?: string
          title?: string
          content?: string
          chapter_number?: number
          word_count?: number
          created_at?: string
          updated_at?: string
        }
      }
    }
  }
}
